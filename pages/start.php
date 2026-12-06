<?php
plugin_register('MantisOidc');

if (!isset($_GET['go'])) {
  MantisOidcPlugin::render_progress_page(
    'Contacting identity provider …', 
    plugin_page('start', true) . '&go', 
    'redirect');
  exit;
}

$client = MantisOidcPlugin::newOidcClient('redirect');
$client->authenticate();
// .
