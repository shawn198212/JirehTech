# Automatic cPanel deployment

The workflow in `.github/workflows/deploy-cpanel.yml` uploads the production
website to cPanel whenever a change reaches the `main` branch. It can also be
started manually from the repository's **Actions** tab.

## One-time setup

In GitHub, open:

`Settings > Secrets and variables > Actions`

Create these repository secrets:

- `CPANEL_FTP_SERVER` — the FTP hostname shown in cPanel.
- `CPANEL_FTP_USERNAME` — a dedicated FTP account for this website.
- `CPANEL_FTP_PASSWORD` — the dedicated FTP account password.

Under the **Variables** tab, create:

- `CPANEL_SERVER_DIR` — the FTP path to the website document root, ending with
  `/`. The primary domain commonly uses `/public_html/`, but the exact path must
  match the directory assigned to the FTP account.

## Recommended cPanel configuration

Create a dedicated account under **cPanel > FTP Accounts** and restrict it to the
website document root. Do not use the main cPanel password.

After the secrets and variable are saved, merge the pull request into `main`.
The merge automatically starts the first deployment.
