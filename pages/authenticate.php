<?php
require_once dirname(__DIR__) . '/core/oidc_user_api.php';
plugin_register('MantisOidc');

MantisOidcPlugin::step('… authenticating …', function () {
  $client = MantisOidcPlugin::newOidcClient('authenticate');
  $client->authenticate();
  $t_data = $client->introspectToken($client->getAccessToken());

  if (empty($t_data->active) || empty($t_data->username)) {
    return array('error' => MantisOidcPlugin::user_unavailable_msg());
  }

  $t_identity = array(
    'username' => $t_data->username,
    'email'    => '',
    'realname' => ''
  );

  $t_status = 'Authenticated as ' . $t_identity['username'] . '.';
  $t_next   = 'login';

  if (false === user_get_id_by_name($t_identity['username'])) {
    if (!plugin_config_get('autoCreateUsers', ON)) {
      return array('error' => MantisOidcPlugin::user_unavailable_msg());
    }
    # profile data is only needed if the account has to be created
    $t_identity['email']    = trim((string) $client->requestUserInfo('email'));
    $t_identity['realname'] = trim((string) $client->requestUserInfo('name'));
    $t_status .= ' Creating your account …';
    $t_next    = 'createAcct';
  }
  else {
    $t_status .= ' Setting up your session …';
  }

  # handed over to the next steps; deliberately no tokens in the session
  $_SESSION['plugin_MantisOidc_identity'] = $t_identity;

  return array(
    'status' => $t_status,
    'next'   => config_get('path') . plugin_page($t_next, true)
  );
});
