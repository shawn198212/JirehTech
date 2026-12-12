import tempfile, os, pathlib, shutil, subprocess, time, re, json, http.client, base64
from urllib.parse import urlencode
with tempfile.TemporaryDirectory() as tmp:
    root=pathlib.Path(tmp)/'web'
    root.mkdir()
    for name in ['personal','owner-lib.php','quotation.php','owner-save.php','home-content.php','quotation-api.php']:
        if name=='personal': shutil.copytree(name,root/name)
        else: shutil.copy(name,root/name)
    router=pathlib.Path(tmp)/'router.php'
    router.write_text("<?php $_SERVER['HTTPS']='on'; return false;")
    import hashlib
    key=os.urandom(20).hex()
    lib=root/'owner-lib.php'
    source=re.sub("const SETUP_DIGEST='[a-f0-9]+';", "const SETUP_DIGEST='"+hashlib.sha256(key.encode()).hexdigest()+"';",lib.read_text())
    lib.write_text(re.sub('const SETUP_UNTIL=[0-9]+;', 'const SETUP_UNTIL='+str(int(time.time())+600)+';',source))
    proc=subprocess.Popen(['php','-S','127.0.0.1:18079','-t',str(root),str(router)],cwd=root)
    try:
        time.sleep(1)
        cookie=''
        def req(path='/personal/',data=None,headers=None):
            global cookie
            c=http.client.HTTPConnection('127.0.0.1',18079,timeout=5)
            hdr={'Cookie':cookie,**(headers or {})}
            if isinstance(data,dict):
                data=urlencode(data)
                hdr['Content-Type']='application/x-www-form-urlencoded'
            c.request('POST' if data is not None else 'GET',path,data,hdr)
            r=c.getresponse()
            if r.getheader('Set-Cookie'): cookie=r.getheader('Set-Cookie').split(';')[0]
            body=r.read()
            assert r.status<500,r.status
            return r.status,body
        def token(body):
            return re.search(rb'name="csrf" value="([a-f0-9]+)"',body).group(1).decode()
        assert req('/personal/?photo=test')[0]==403
        assert req('/quotation.php')[0]==302
        assert req('/quotation-api.php',{})[0]==403
        csrf=token(req()[1])
        assert b'Send email code' not in req()[1]
        pw=os.urandom(16).hex()
        setup=dict(action='setup',csrf=csrf,username='shan',password=pw)
        assert req(data=setup)[0]==200
        assert req(data=dict(setup,key='wrong'))[0]==200
        assert req(data=dict(setup,key=key,username='other'))[0]==200
        assert req(data=dict(setup,key=key))[0]==303
        account=json.loads((pathlib.Path(tmp)/'.jireh-owner-v1'/'account.json').read_text())
        assert account['username']=='shan' and account['hash']!=pw
        page=req()[1]
        assert b'Private photos' in page
        csrf=token(page)
        assert req(data=dict(action='publish',title='Test',csrf=csrf))[0]==303
        assert json.loads(req('/home-content.php')[1])['title']=='Test'
        assert req('/quotation.php')[0]==200
        doc=dict(customer_name='Test',type='invoice',items=[dict(quantity=1,unit_price=25)])
        assert json.loads(req('/owner-save.php',json.dumps(doc),{'X-CSRF-Token':csrf})[1])['quotation_no'].startswith('INV-')
        png=base64.b64decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII=')
        upload=b'--sample\r\nContent-Disposition: form-data; name="photos[]"; filename="test.png"\r\nContent-Type: image/png\r\n\r\n'+png+b'\r\n--sample--\r\n'
        assert req('/personal/?x=1',upload.replace(b'--sample\r\n',b'--sample\r\nContent-Disposition: form-data; name="action"\r\n\r\nupload\r\n--sample\r\n',1),{'Content-Type':'multipart/form-data; boundary=sample','X-CSRF-Token':csrf})[0]==303
        photo=re.search(rb'\?photo=([a-z0-9.]+)',req()[1]).group(1).decode()
        assert req('/personal/?photo='+photo)[1]==png
        old=pw
        pw=os.urandom(16).hex()
        assert req(data=dict(action='password',csrf=csrf,current=old,next=pw,repeat=pw))[0]==303
        csrf=token(req()[1])
        assert req(data=dict(action='logout',csrf=csrf))[0]==303
        assert req('/personal/?photo='+photo)[0]==403
        csrf=token(req()[1])
        assert req(data=dict(setup,key=key,csrf=csrf,password=os.urandom(16).hex()))[0]==200
        assert req(data=dict(action='login',csrf=csrf,username='shan',password=pw))[0]==303
    finally:
        proc.terminate()
        proc.wait()
