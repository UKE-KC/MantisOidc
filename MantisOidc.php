<?php
require_once __DIR__ . '/vendor/autoload.php';
use Jumbojett\OpenIDConnectClient;
 
/**
 * Oidc client that records the authorization URL instead of sending a
 * Location header and exiting, so that a background (fetch) request can hand
 * the URL to the browser as a JSON 'redirect'.
 */
class MantisOidcClient extends OpenIDConnectClient {
  public $authorizationUrl = null;
 
  public function redirect($url) {
    $this->authorizationUrl = $url;
  }
}
 
class MantisOidcPlugin extends MantisPlugin {
 
  var $cmv_pages;
  var $current_page;
 
  function register() {
    $this->name = 'Mantis OpenID-Connect';
    $this->description = 'Add Oidc authentication to MantisBT. Fork of FSD-Christian-ADM/MantisOidc.';
    $this->page = '';
    $this->version = '1.0.1';
    $this->requires = array(
      'MantisCore' => '2.29.0'
    );
    $this->author = 'odeppe';
    $this->contact = 'o.deppe@uke.de';
    $this->url = 'https://github.com/UKE-KC/MantisOidc';
  }
 
  function init() {
    $this->cmv_pages = array(
      'login_page.php',
      'login_password_page.php'
    );
    $this->current_page = basename($_SERVER['PHP_SELF']);
  }
 
  function hooks() {
    return array(
      'EVENT_LAYOUT_RESOURCES' => 'resources'
    );
  }
 
  function config() {
    return array(
      'clientId' => '',
      'clientSecret' => '',
      # create Mantis users automatically on their first successful Oidc login
      'autoCreateUsers' => ON
    );
  }
 
  function resources() {
    if (!in_array($this->current_page, $this->cmv_pages)) {
      return '';
    }
    if ('true' == plugin_config_get('auto_login', false)) {
      // stash deep link so user can access the desired page after logging in
      $_SESSION['plugin_MantisOidc_get_param_stash'] = $_GET;
      print_header_redirect(plugin_page('start', true));
    } else {
      return '
        <meta name="start" content="' . plugin_page('start') . '" />
        <meta name="MantisOidc_seperator_text" content="' . plugin_lang_get('seperator_text') . '" />
        <meta name="MantisOidc_hide_credentials_login" content="' . 
          plugin_config_get('hide_credentials_login', 'false') . '" />                    
        <style>
          #plugin_mantisoidc_separator {
            display: flex;
            align-items: center;
            text-align: center;
            margin-block: 1rem;;
            color: #889;
          }
          #plugin_mantisoidc_separator::before,
          #plugin_mantisoidc_separator::after {
            content: "";
            flex: 1;
            border-bottom: 1px solid #889;
          }
          #plugin_mantisoidc_separator:not(:empty)::before {
            margin-right: .25em;
          }
          #plugin_mantisoidc_separator:not(:empty)::after {
            margin-left: .25em;
          }
          #plugin_mantisoidc_login_button {				        
            background-color: #008aaa;
            color: white;
            display:grid;				        
            padding: 1rem;
            padding-left: 2rem;
            border-radius: 5rem;
            place-items: center;
            font-size: 110%;				        
          }
          #plugin_mantisoidc_login_button::before {				
            content:"' . plugin_config_get('login_button_text', plugin_lang_get('login_button_default')) . '";
          }
          #plugin_mantisoidc_login_button:hover {
            text-decoration: none;
            background-color: #006888;
          }
        </style>
        <script type="text/javascript" src="' . plugin_file('plugin.js') . '"></script>
      ';
    }
  }
 
  public static function newOidcClient($p_page) {
    $oidcConfigFile = plugin_config_get('oidcConfigFile');
    $secretFile = plugin_config_get('secretFile');
    $param = json_decode(file_get_contents($oidcConfigFile) , true);
    if ($param['end_session_endpoint'] ?? false) {
      $param['end_session_endpoint'] = $param['issuer'].'/logout';
    }
 
    $client = new MantisOidcClient(
      $param['issuer'],
      plugin_config_get('clientID'),
      file_get_contents($secretFile)
    );
    $client->providerConfigParam($param);
    $client->setRedirectUrl(config_get('path') . plugin_page($p_page, true));
    $client->setTokenEndpointAuthMethodsSupported(['client_secret_post']);
    return $client;
  }
 
  /**
   * One URL, two behaviours, selected by the X-Requested-With header:
   *  - browser navigation: paint the progress shell, which re-requests this same URL
   *  - background request: run $p_handler and answer with JSON
   *
   * The handler returns an array with an optional 'status' and either 'next'
   * (URL of the next background step), 'redirect' (URL to navigate to) or
   * 'error'. Exceptions are reported as errors.
   */
  public static function step($p_message, callable $p_handler) {
    $t_is_ajax = isset($_SERVER['HTTP_X_REQUESTED_WITH']) &&
      strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
 
    header('Cache-Control: no-store, no-cache, must-revalidate');
 
    if (!$t_is_ajax) {
      self::render_progress_page($p_message, $_SERVER['REQUEST_URI']);
      exit;
    }
 
    header('Content-Type: application/json; charset=utf-8');
    try {
      echo json_encode($p_handler());
    }
    catch (Exception $e) {
      http_response_code(400);
      echo json_encode(array(
        'error' => $e->getMessage(),
        'file'  => $e->getFile(),
        'line'  => $e->getLine()
      ));
    }
    exit;
  }
 
  private static function render_progress_page($p_message, $p_url) {
    header('Content-Type: text/html; charset=utf-8');
    $message = htmlspecialchars($p_message, ENT_QUOTES, 'UTF-8');
    $url = htmlspecialchars($p_url, ENT_QUOTES, 'UTF-8');
    $js = htmlspecialchars(plugin_file('progress.js'), ENT_QUOTES, 'UTF-8');
?>
    <!DOCTYPE html>
    <html>
      <head>
        <title>Signing in...</title>
        <script src="<?php echo $js; ?>"></script>
        <style>
          body { font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
            display: flex; justify-content: center; align-items: center; height: 100vh;
            margin: 0; background: #f5f5f5; color: #333;
          }
          .card { background: #fff; padding: 2rem 3rem; border-radius: 6px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1); text-align: center; }
        </style>
      </head>
      <body>
        <div class="card" id="oidc-status" data-url="<?php echo $url; ?>">
          <?php echo $message; ?>
        </div>
      </body>
    </html>
<?php
  }

  public static function user_unavailable_msg() {
    return sprintf(
      plugin_lang_get( 'user_not_available' ),
      string_html_specialchars( config_get_global( 'webmaster_email' ) )
    );
  }

}
// .
