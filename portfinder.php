<?php
// The Port Finder page (Status/Control > Port Finder). All the work happens in lib/app.js in the browser.
$pfApi = 'plugin.php?plugin=fpp-PortFinder&page=api.php&nopage=1';
$pfV = '1.0.0';
$pfAsset = function ($file) use ($pfApi, $pfV) {
    return htmlspecialchars($pfApi . '&action=asset&file=' . $file . '&v=' . $pfV, ENT_QUOTES);
};
?>
<link rel="stylesheet" href="<?php echo $pfAsset('app.css'); ?>">
<div id="pf-root" data-api="<?php echo htmlspecialchars($pfApi, ENT_QUOTES); ?>">Loading Port Finder&hellip;</div>
<noscript>Port Finder needs JavaScript.</noscript>
<script src="<?php echo $pfAsset('core.js'); ?>"></script>
<script src="<?php echo $pfAsset('app.js'); ?>"></script>
