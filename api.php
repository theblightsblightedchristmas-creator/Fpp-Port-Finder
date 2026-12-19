<?php
/* Port Finder API. Reached as: plugin.php?plugin=fpp-PortFinder&page=api.php&nopage=1&action=...
 *   data   (GET)   the saved show data, plus this FPP's own models and pixel outputs
 *   save   (POST)  store the show data (JSON body)
 *   asset  (GET)   serves lib/core.js, lib/app.js, lib/app.css
 * Files are only ever written inside FPP's config folder. */
global $settings;
define('PF_VERSION', '1.0.0');
define('PF_MAX_BYTES', 8 * 1024 * 1024);

$pfCfg = (isset($settings['configDirectory']) && $settings['configDirectory']) ? $settings['configDirectory'] : '/home/fpp/media/config';
$pfStore = $pfCfg . '/plugin.fpp-PortFinder.json';
$pfAction = isset($_GET['action']) ? (string)$_GET['action'] : 'data';

function pf_send($body, $code = 200) {
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo $body;
    exit;
}
function pf_fail($msg, $code) { pf_send(json_encode(array('ok' => false, 'error' => $msg)), $code); }

function pf_read_json_file($path) {
    if (!is_readable($path)) return null;
    $d = json_decode((string)file_get_contents($path), true);
    return is_array($d) ? $d : null;
}

// What FPP itself knows: overlay models (names + channels) and the pixel strings on its own outputs.
function pf_fpp_snapshot($cfgDir) {
    $models = array();
    $local = array();
    $mo = pf_read_json_file($cfgDir . '/model-overlays.json');
    if ($mo && isset($mo['models']) && is_array($mo['models'])) {
        foreach ($mo['models'] as $m) {
            if (!is_array($m) || !isset($m['Name'])) continue;
            $models[] = array(
                'name'  => (string)$m['Name'],
                'start' => (int)(isset($m['StartChannel']) ? $m['StartChannel'] : 0),
                'count' => (int)(isset($m['ChannelCount']) ? $m['ChannelCount'] : 0),
            );
        }
    }
    $files = glob($cfgDir . '/co-*.json');
    if (!$files) $files = array();
    sort($files);
    foreach ($files as $file) {
        $d = pf_read_json_file($file);
        if (!$d || !isset($d['channelOutputs']) || !is_array($d['channelOutputs'])) continue;
        foreach ($d['channelOutputs'] as $co) {
            if (!is_array($co) || empty($co['outputs']) || !is_array($co['outputs'])) continue;
            foreach ($co['outputs'] as $out) {
                if (!is_array($out) || !isset($out['portNumber']) || empty($out['virtualStrings'])) continue;
                $port = (int)$out['portNumber'] + 1;                  // FPP counts ports from 0
                foreach ($out['virtualStrings'] as $vs) {
                    $pix = (int)(isset($vs['pixelCount']) ? $vs['pixelCount'] : 0);
                    if ($pix <= 0) continue;
                    $order = isset($vs['colorOrder']) ? (string)$vs['colorOrder'] : 'RGB';
                    $local[] = array(
                        'name'   => isset($vs['description']) ? trim((string)$vs['description']) : '',
                        'port'   => $port,
                        'start'  => (int)(isset($vs['startChannel']) ? $vs['startChannel'] : 0) + 1,   // stored 0-based
                        'count'  => $pix * (strlen($order) >= 4 ? 4 : 3),
                        'pixels' => $pix,
                    );
                }
            }
        }
    }
    return array('models' => $models, 'local' => $local);
}

if ($pfAction === 'asset') {
    $types = array('core.js' => 'application/javascript', 'app.js' => 'application/javascript', 'app.css' => 'text/css');
    $f = isset($_GET['file']) ? (string)$_GET['file'] : '';
    if (!isset($types[$f])) { http_response_code(404); header('Content-Type: text/plain'); echo 'Not found'; exit; }
    header('Content-Type: ' . $types[$f] . '; charset=utf-8');
    header('Cache-Control: no-cache');
    readfile(__DIR__ . '/lib/' . $f);
    exit;
}

if ($pfAction === 'save') {
    if (!isset($_SERVER['REQUEST_METHOD']) || $_SERVER['REQUEST_METHOD'] !== 'POST') pf_fail('Use POST to save.', 405);
    $raw = file_get_contents('php://input');
    if ($raw === false || $raw === '') pf_fail('Nothing to save.', 400);
    if (strlen($raw) > PF_MAX_BYTES) pf_fail('That is too much data (limit 8 MB).', 413);
    $d = json_decode($raw, true);
    if (!is_array($d) || !array_key_exists('sources', $d) || !array_key_exists('manual', $d) || !array_key_exists('settings', $d)) {
        pf_fail('That is not Port Finder data.', 400);
    }
    if (!is_dir($pfCfg) || !is_writable($pfCfg)) pf_fail('FPP\'s config folder is not writable, so nothing can be saved.', 500);
    $tmp = $pfStore . '.tmp' . getmypid();
    if (file_put_contents($tmp, $raw, LOCK_EX) === false) pf_fail('Could not write the file.', 500);
    if (is_file($pfStore)) @copy($pfStore, $pfStore . '.bak');           // keep the previous version
    if (!@rename($tmp, $pfStore)) { @unlink($tmp); pf_fail('Could not replace the saved file.', 500); }
    pf_send(json_encode(array('ok' => true, 'bytes' => strlen($raw))));
}

if ($pfAction === 'data') {
    $raw = is_readable($pfStore) ? file_get_contents($pfStore) : '';
    if ($raw === false || $raw === '' || json_decode($raw) === null) $raw = 'null';     // stored as-is so {} stays {}
    pf_send('{"version":' . json_encode(PF_VERSION) .
            ',"host":' . json_encode(php_uname('n')) .
            ',"writable":' . ((is_dir($pfCfg) && is_writable($pfCfg)) ? 'true' : 'false') .
            ',"fpp":' . json_encode(pf_fpp_snapshot($pfCfg)) .
            ',"data":' . $raw . '}');
}

pf_fail('Unknown action.', 400);
