<?php
// Port Finder API. Called as: plugin.php?plugin=fpp-PortFinder&page=api.php&nopage=1&action=auto|save
global $settings;
header('Content-Type: application/json');

$cfgDir = (isset($settings['configDirectory']) && $settings['configDirectory'])
    ? $settings['configDirectory'] : '/home/fpp/media/config';
$store  = $cfgDir . '/plugin.fpp-PortFinder.json';
$action = isset($_GET['action']) ? $_GET['action'] : 'auto';

function pf_read($path) {
    if (!is_readable($path)) return null;
    $d = json_decode(file_get_contents($path), true);
    return is_array($d) ? $d : null;
}

if ($action === 'save') {
    $body = json_decode(file_get_contents('php://input'), true);
    if (!is_array($body) || !isset($body['props']) || !is_array($body['props'])) {
        http_response_code(400);
        echo json_encode(['ok' => false, 'error' => 'Bad request body']);
        exit;
    }
    $clean = [];
    foreach ($body['props'] as $r) {
        if (!is_array($r)) continue;
        $name = trim((string)($r['name'] ?? ''));
        if ($name === '') continue;
        $clean[] = [
            'name'       => substr($name, 0, 120),
            'controller' => substr((string)($r['controller'] ?? ''), 0, 80),
            'port'       => substr((string)($r['port'] ?? ''), 0, 40),
            'start'      => max(0, intval($r['start'] ?? 0)),
            'count'      => max(0, intval($r['count'] ?? 0)),
            'notes'      => substr((string)($r['notes'] ?? ''), 0, 200),
        ];
    }
    $ok = @file_put_contents($store, json_encode(['props' => $clean], JSON_PRETTY_PRINT)) !== false;
    echo json_encode(['ok' => $ok, 'saved' => count($clean)]);
    exit;
}

// ---- action=auto : models + this FPP's own pixel ports + saved props ----
$models = [];
$mo = pf_read($cfgDir . '/model-overlays.json');
if ($mo && isset($mo['models']) && is_array($mo['models'])) {
    foreach ($mo['models'] as $m) {
        $start = intval($m['StartChannel'] ?? 0);
        $count = intval($m['ChannelCount'] ?? 0);
        if (!isset($m['Name'])) continue;
        $models[] = ['name' => (string)$m['Name'], 'start' => $start, 'count' => $count];
    }
}

$local = [];
foreach (glob($cfgDir . '/co-*.json') ?: [] as $file) {
    $d = pf_read($file);
    if (!$d || !isset($d['channelOutputs']) || !is_array($d['channelOutputs'])) continue;
    foreach ($d['channelOutputs'] as $co) {
        if (empty($co['outputs']) || !is_array($co['outputs'])) continue;
        $type = isset($co['type']) ? $co['type'] : basename($file);
        foreach ($co['outputs'] as $out) {
            if (!isset($out['portNumber']) || empty($out['virtualStrings'])) continue;
            $port = intval($out['portNumber']) + 1;
            foreach ($out['virtualStrings'] as $vs) {
                $pix = intval($vs['pixelCount'] ?? 0);
                if ($pix <= 0) continue;
                $order = isset($vs['colorOrder']) ? (string)$vs['colorOrder'] : 'RGB';
                $cpp = (strlen($order) >= 4) ? 4 : 3;
                $local[] = [
                    'name'       => isset($vs['description']) ? (string)$vs['description'] : '',
                    'controller' => 'This FPP (' . $type . ')',
                    'port'       => 'Port ' . $port,
                    'start'      => intval($vs['startChannel'] ?? 0) + 1,   // FPP stores 0-based
                    'count'      => $pix * $cpp,
                ];
            }
        }
    }
}

$saved = pf_read($store);
echo json_encode([
    'models' => $models,
    'local'  => $local,
    'props'  => ($saved && isset($saved['props'])) ? $saved['props'] : [],
]);
