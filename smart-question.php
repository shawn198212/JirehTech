<?php
declare(strict_types=1);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
function done(int $code, bool $success, string $message): void { http_response_code($code); echo json_encode(['success'=>$success,'message'=>$message]); exit; }
if ($_SERVER['REQUEST_METHOD'] !== 'POST') done(405, false, 'Method not allowed.');
if (!empty($_POST['website'] ?? '')) done(200, true, 'Accepted.');
if (time() - (int)($_SESSION['smart_question_time'] ?? 0) < 30) done(429, false, 'Please wait before sending again.');
$question = trim(strip_tags((string)($_POST['question'] ?? '')));
$reply = trim((string)($_POST['reply_email'] ?? ''));
if (mb_strlen($question) < 5 || mb_strlen($question) > 500) done(422, false, 'Invalid question.');
if ($reply !== '' && !filter_var($reply, FILTER_VALIDATE_EMAIL)) done(422, false, 'Invalid reply email.');
$clean = static fn(string $value, int $max): string => mb_substr(trim(strip_tags($value)), 0, $max);
$page = $clean((string)($_POST['page_url'] ?? ''), 500);
$referrer = $clean((string)($_POST['referrer'] ?? 'Direct visit'), 500);
$timezone = $clean((string)($_POST['timezone'] ?? 'Unknown'), 100);
$browser = $clean((string)($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown'), 500);
$body = "New website IT question\n\nQuestion:\n{$question}\n\nReply email: " . ($reply ?: 'Not provided') . "\nPage: {$page}\nReferrer: {$referrer}\nTime: " . gmdate('Y-m-d H:i:s') . " UTC\nTimezone: {$timezone}\nBrowser: {$browser}\n";
$headers = ['From: Jireh-Tech Website <website@jireh-tech.my>','Content-Type: text/plain; charset=UTF-8'];
if ($reply !== '') $headers[] = 'Reply-To: ' . $reply;
if (!mail('nshan198212@gmail.com', 'New website IT question - Jireh-Tech', $body, implode("\r\n", $headers))) done(500, false, 'Email delivery failed.');
$_SESSION['smart_question_time'] = time();
done(200, true, 'Sent successfully.');