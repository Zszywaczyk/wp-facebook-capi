<?php

namespace Integration\Facebook;

defined('ABSPATH') or die('Direct access not allowed');

use FacebookAds\Api;
use FacebookAds\Logger\CurlLogger;
use FacebookAds\Object\ServerSide\ActionSource;
use FacebookAds\Object\ServerSide\Content;
use FacebookAds\Object\ServerSide\CustomData;
use FacebookAds\Object\ServerSide\DeliveryCategory;
use FacebookAds\Object\ServerSide\Event;
use FacebookAds\Object\ServerSide\EventRequest;
use FacebookAds\Object\ServerSide\UserData;
use Integration\Facebook\FacebookCapiPageView as FacebookFacebookCapiPageView;
use Integration\Facebook\Model\User;
use \WP_REST_Request as WP_REST_Request; 
use \WP_REST_Response as WP_REST_Response;
use WP_Session_Tokens;

class FacebookCapiPageView {
    private static $eventId;

    public function __construct() {
        FacebookCapiPageView::setEventId();

		add_action('rest_api_init', array($this, 'register_rest_api'));
		add_action('init', array($this, 'setcookieForFbclid'));
        add_action('wp_head', array(__CLASS__, 'renderPixelCode'));
    }

	public function register_rest_api(){
		register_rest_route('fb/v1', 'pageView',
			array(
				'methods' => 'POST',
				'callback' => array(__CLASS__, 'runRestRequest'),
				'permission_callback' => '__return_true'
			)
		);
	}

    public static function renderPixelCode() {
        if(FacebookCapiSettings::is_robot()) return;
		?>
        <!-- Facebook Pixel -->
        <script>
            !function(f,b,e,v,n,t,s)
            {if(f.fbq)return;n=f.fbq=function(){n.callMethod?
                n.callMethod.apply(n,arguments):n.queue.push(arguments)};
                if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';
                n.queue=[];t=b.createElement(e);t.async=!0;
                t.src=v;s=b.getElementsByTagName(e)[0];
                s.parentNode.insertBefore(t,s)}(window, document,'script',
                'https://connect.facebook.net/en_US/fbevents.js');
            fbq( 'init', '<?php echo FacebookCapiSettings::getPixelId(); ?>', { <?php echo User::getUserDataForPixel(); ?> } );
        </script>
		<script>
			console.log('<?php echo "https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]" . '?action=fb-capi-ajax' . '&userExternalId='.User::$externalId; ?>');
			<?php $timeForNonce = time();?>
			var pageViewRestUrl = '<?php echo FacebookCapiSettings::getRestUrl(); ?>' + 'pageView/';
			fetch( pageViewRestUrl, {
				headers: {
      				'Content-Type': 'application/json',
      				'Cache-Control': 'no-cache',
					'Accept': 'application/json',
    			},
				credentials: 'same-origin',
				method  : 'post',
				body : JSON.stringify({
					event_source_url: (window.location.origin + window.location.pathname + window.location.search),
					nonce: '<?php echo wp_create_nonce("https://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]" . '?action=fb-capi-ajax' . '&userExternalId='.User::$externalId); ?>',
				})
			}).then( async (response) => {
				if(response.status === 200){
					var responseObj = {event_id: ''}
					responseObj = JSON.parse(await response.text());
					await fbq( 'track', 'PageView', {}, { eventID: responseObj.event_id } );
				}
			});
		</script>
        <noscript><img height="1" width="1" style="display:none"
                       src="https://www.facebook.com/tr?id=<?php echo FacebookCapiSettings::getPixelId(); ?>&ev=PageView&noscript=1"
            /></noscript>
        <!--/ Facebook Pixel -->
        <?php
    }

	public function setcookieForFbclid() {
		if( (!isset($_COOKIE['_fbc']) || empty($_COOKIE['_fbc'])) && (isset($_GET['fbclid'])) && (!empty($_GET['fbclid'])) ){
            $siteFbc = 'fb.1.'.time().'.'.$_GET['fbclid'];
            setcookie('SITEFBC', $siteFbc, strtotime("+3 months"), '/');
            $_COOKIE['SITEFBC'] = $siteFbc;
        }
	}

    public static function runRestRequest(WP_REST_Request $requestData) {

		$parameters = $requestData->get_params();
		$eventSourceUrl = $parameters['event_source_url'] ?? null; //referer from client js fetch
		$nonce = $parameters['nonce'] ?? null;

		if( ! isset($nonce) || ! isset($eventSourceUrl) ) {
    	    return new WP_REST_Response(array(
    	        'response' => 'PageView action denied. Empty parameters. Code: 1',
    	    ), 403);
    	}
		if( ! wp_verify_nonce( $nonce, $eventSourceUrl.'?action=fb-capi-ajax' . '&userExternalId='.User::$externalId) ){
			return new WP_REST_Response(array(
    	        'response' => 'PageView action denied. Invalid nonce. Code: 2',
				'User::$externalId' => $eventSourceUrl.'?action=fb-capi-ajax' . '&userExternalId='.User::$externalId,
				'referer' => $requestData->get_header('referer')
    	    ), 403);
		}
		if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($requestData->get_header('referer'))))){
    	    return new \WP_REST_Response(array(
    	        'response' => 'PageView action denied. Bad headers. Code: 3',
    	    ),403);
    	}
		if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($eventSourceUrl)))){
    	    return new \WP_REST_Response(array(
    	        'response' => 'PageView action denied. Bad event source. Code: 4',
    	    ),403);
    	}

        $access_token = FacebookCapiSettings::getAccessToken();
        $pixel_id = FacebookCapiSettings::getPixelId();

        $api = Api::init(null, null, $access_token);
        $api->setLogger(new CurlLogger());

        $fbp = !empty($_GET['_fbp'])?       $_GET['_fbp']      :null;
        $fbc = !empty($_GET['SITEFBC'])?    $_GET['SITEFBC']   :null;
        if( !empty($_COOKIE['_fbc']) ){
            $fbc = $_COOKIE['_fbc'];
        }
        if( !empty($_COOKIE['_fbp']) ){
            $fbp = $_COOKIE['_fbp'];
        }

        $user_data = (new UserData())
            ->setEmail(User::$email)
            ->setPhone(User::$tel)
            ->setFirstName(User::$fname)
            ->setClientIpAddress($_SERVER['REMOTE_ADDR'])
            ->setClientUserAgent($_SERVER['HTTP_USER_AGENT'])
            ->setExternalId(User::$externalId)
            ->setFbp($fbp)
            ->setFbc($fbc);

        //$eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";


        $event = (new Event())
            ->setEventName('PageView')
            ->setEventTime(time())
            ->setEventSourceUrl($eventSourceUrl)
            ->setUserData($user_data)
            ->setEventId(FacebookCapiPageView::getEventId())
            ->setActionSource(ActionSource::WEBSITE);

        $events = array();
        array_push($events, $event);

        $request = (new EventRequest($pixel_id))
            ->setEvents($events);

        if(FacebookCapiSettings::getMyIpForTesting() === $_SERVER['REMOTE_ADDR'] && FacebookCapiSettings::isTestingOn() === true){
            $request->setTestEventCode( FacebookCapiSettings::getTestKey() );
        }

        $request->execute();

		$response = new WP_REST_Response();
    	$response->set_status(200);
		$response->set_data(array(
			'event_id' => FacebookCapiPageView::getEventId(),
			'fbp' => $fbp,
			'fbc' => $fbc
		));

    	
		return rest_ensure_response( $response );
    }

    /**
     * @return mixed
     */
    public static function getEventId()
    {
        return self::$eventId;
    }

    /**
     * @param mixed $eventId
     */
    public static function setEventId(): void
    {
        self::$eventId = time().'.'.rand(1000000, 9999999);
    }



}
new FacebookCapiPageView();
