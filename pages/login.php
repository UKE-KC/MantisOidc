<?php
require_once dirname(__DIR__) . '/core/oidc_user_api.php';
plugin_register('MantisOidc');

MantisOidcPlugin::step('Setting up your session …', function () {
  # single use: read it and remove it
  $t_identity = $_SESSION['plugin_MantisOidc_identity'] ?? null;
  unset($_SESSION['plugin_MantisOidc_identity']);

  # read before logging in, as a successful login may start a new session
  $t_stash = $_SESSION['plugin_MantisOidc_get_param_stash'] ?? array();

  if (!is_array($t_identity)) {
    throw new Exception('No authenticated identity found. Please start the sign-in again.');
  }

  $t_user_id = user_get_id_by_name($t_identity['username']);

  $t_login_success = (
    false !== $t_user_id
    && user_is_enabled($t_user_id)
    && user_is_login_request_allowed($t_user_id)
    && !user_is_anonymous($t_user_id)
  );

  if (!$t_login_success) {
    return array('error' => MantisOidcPlugin::user_unavailable_msg());
  }

  user_increment_login_count($t_user_id);
  user_reset_failed_login_count_to_zero($t_user_id);
  user_reset_lost_password_in_progress_count_to_zero($t_user_id);

  auth_set_cookies($t_user_id, false);
  auth_set_tokens($t_user_id);

  if (!empty($t_stash) && isset($t_stash['return'])) {
    $t_redirect = $t_stash['return'];
    if (substr($t_redirect, 0, 1) != '/') {
      $t_redirect = '/' . $t_redirect;
    }
  }
  else {
    $t_redirect = config_get('path') . '/index.php';
  }

  return array(
    'status'   => 'Login done.',
    'redirect' => string_sanitize_url(rtrim($t_redirect, '/'))
  );
});
// .
