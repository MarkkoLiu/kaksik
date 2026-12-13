<?php
// Password-protected usage stats for agent.md
$dataDir = '/data02/virt62228/kaksik-data';
$hash = trim(@file_get_contents($dataDir . '/stats_password_hash'));
$user = $_SERVER['PHP_AUTH_USER'] ?? '';
$pass = $_SERVER['PHP_AUTH_PW'] ?? '';
if (!$hash || $user !== 'kaksik' || !password_verify($pass, $hash)) {
    header('WWW-Authenticate: Basic realm="kaksik stats"');
    http_response_code(401);
    exit('Login required');
}

function kind($ua) {
    $u = strtolower($ua);
    if ($u === '') return 'Other';
    foreach (['claude', 'anthropic', 'openai', 'chatgpt', 'gpt', 'perplexity', 'gemini', 'google-extended', 'copilot', 'cursor'] as $k)
        if (str_contains($u, $k)) return 'AI agent';
    foreach (['curl', 'wget', 'python', 'node', 'axios', 'go-http', 'httpx', 'fetch', 'undici', 'java', 'ruby', 'powershell', 'okhttp'] as $k)
        if (str_contains($u, $k)) return 'Script / tool';
    foreach (['bot', 'crawl', 'spider', 'preview', 'slurp'] as $k)
        if (str_contains($u, $k)) return 'Bot / crawler';
    if (str_contains($u, 'mozilla')) return 'Browser';
    return 'Other';
}

$total = 0; $visitors = []; $agentHits = 0; $agentVisitors = []; $days = []; $kinds = []; $agents = []; $recent = [];
$fh = @fopen($dataDir . '/hits.tsv', 'r');
if ($fh) {
    while (($l = fgets($fh)) !== false) {
        $p = explode("\t", rtrim($l, "\n"), 4);
        if (count($p) < 4) continue;
        [$t, $m, $v, $ua] = $p;
        $total++;
        $visitors[$v] = true;
        $d = substr($t, 0, 10);
        $days[$d] ??= ['hits' => 0, 'v' => []];
        $days[$d]['hits']++; $days[$d]['v'][$v] = true;
        $k = kind($ua);
        $kinds[$k] = ($kinds[$k] ?? 0) + 1;
        if ($k === 'AI agent' || $k === 'Script / tool') { $agentHits++; $agentVisitors[$v] = true; }
        $short = $ua === '' ? '(none)' : substr($ua, 0, 80);
        $agents[$short] = ($agents[$short] ?? 0) + 1;
        $recent[] = [$t, $k, $short];
        if (count($recent) > 20) array_shift($recent);
    }
    fclose($fh);
}
krsort($days); arsort($kinds);
$kinds += array_fill_keys(['AI agent', 'Script / tool', 'Browser', 'Bot / crawler', 'Other'], 0); arsort($agents);
$h = fn($s) => htmlspecialchars($s, ENT_QUOTES);
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="robots" content="noindex">
<meta name="viewport" content="width=device-width,initial-scale=1"><title>kaksik agent.md stats</title>
<style>
body{font:15px/1.5 system-ui,sans-serif;max-width:820px;margin:2rem auto;padding:0 1rem;color:#222}
.big{display:flex;gap:1rem;flex-wrap:wrap}.big div{flex:1;min-width:150px;border:1px solid #ddd;border-radius:8px;padding:1rem}
.big b{display:block;font-size:2rem}table{border-collapse:collapse;width:100%;margin:.5rem 0 1.5rem}
td,th{text-align:left;padding:.3rem .5rem;border-bottom:1px solid #eee}th{color:#666;font-weight:500}td.n{text-align:right}
</style></head><body>
<h1>kaksik.error.ee/agent.md</h1>
<div class="big">
<div style="border-color:#4a7;background:#f3fbf6"><b><?= $agentHits ?></b>agent fetches<br><small>AI agents + scripts/tools</small></div>
<div style="border-color:#4a7;background:#f3fbf6"><b><?= count($agentVisitors) ?></b>unique agent visitors</div>
<div><b><?= $total ?></b>total fetches<br><small>incl. browser visits</small></div>
<div><b><?= count($visitors) ?></b>unique visitors</div>
<div><b><?= $days[gmdate('Y-m-d')]['hits'] ?? 0 ?></b>fetches today (UTC)</div>
</div>
<h2>By type</h2><table><?php foreach ($kinds as $k => $n): ?><tr><td><?= $h($k) ?></td><td class="n"><?= $n ?></td></tr><?php endforeach ?></table>
<h2>Per day</h2><table><tr><th>Day (UTC)</th><th>Fetches</th><th>Unique visitors</th></tr>
<?php foreach ($days as $d => $x): ?><tr><td><?= $d ?></td><td class="n"><?= $x['hits'] ?></td><td class="n"><?= count($x['v']) ?></td></tr><?php endforeach ?></table>
<h2>Clients</h2><table><?php foreach (array_slice($agents, 0, 15, true) as $a => $n): ?><tr><td><?= $h($a) ?></td><td class="n"><?= $n ?></td></tr><?php endforeach ?></table>
<h2>Latest 20</h2><table><?php foreach (array_reverse($recent) as [$t, $k, $a]): ?><tr><td><?= $h($t) ?></td><td><?= $h($k) ?></td><td><?= $h($a) ?></td></tr><?php endforeach ?></table>
<p style="color:#888">Visitors are counted by a hashed IP, so a class on one network may show as fewer visitors.</p>
</body></html>
