<?php
require_once dirname(__DIR__) . '/core/oidc_user_api.php';
plugin_register('MantisOidc');

MantisOidcPlugin::step('Creating your account …', function () {
  $t_identity = $_SESSION['plugin_MantisOidc_identity'] ?? null;

  if (!is_array($t_identity)) {
    throw new Exception('No authenticated identity found. Please start the sign-in again.');
  }

  if (false === user_get_id_by_name($t_identity['username'])) {
    $t_username = $p_identity['username'];
    $t_email    = $p_identity['email'];
    $t_realname = $p_identity['realname'];

    if( !user_is_name_valid($t_username) ||
        !user_is_name_unique($t_username) ||
	!user_is_realname_unique($t_username, $t_realname) ||
        !email_is_valid( $t_email )) {
      throw new Exception('Account creation failed: User or real name not unique or invalid or email address invalid.');
    }

    user_create(
        $t_username,
        auth_generate_random_password(),   # never used for Oidc logins
        $t_email,
        config_get( 'default_new_account_access_level' ),
        false,   # protected
        true,    # enabled
        $t_realname
    );
  }

  return array(
    'status' => 'Account created. Setting up your session …',
    'next'   => config_get('path') . plugin_page('login', true)
  );
});
// .
