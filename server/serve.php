<?php
// Logs one line per fetch of agent.md, then returns the file unchanged.
$file = __DIR__ . '/agent.md';
$dataDir = '/data02/virt62228/kaksik-data';
$log = $dataDir . '/hits.tsv';

$ip = $_SERVER['REMOTE_ADDR'] ?? '';
$saltFile = $dataDir . '/salt';
if (!is_file($saltFile)) { @file_put_contents($saltFile, bin2hex(random_bytes(16))); }
$salt = @file_get_contents($saltFile) ?: 'kaksik';
// Store a hashed IP only: enough to count unique visitors, not to identify anyone
$visitor = substr(hash('sha256', $salt . $ip), 0, 12);
$ua = str_replace(["\t", "\n", "\r"], ' ', substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 300));
$line = gmdate('c') . "\t" . ($_SERVER['REQUEST_METHOD'] ?? 'GET') . "\t" . $visitor . "\t" . $ua . "\n";
@file_put_contents($log, $line, FILE_APPEND | LOCK_EX);

header('Content-Type: text/markdown; charset=utf-8');
header('Cache-Control: no-cache');
header('Content-Length: ' . filesize($file));
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'HEAD') { readfile($file); }
