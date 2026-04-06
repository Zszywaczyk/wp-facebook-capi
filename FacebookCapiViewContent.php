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
use Integration\Facebook\Model\User;

class FacebookCapiViewContent {
    private static $eventId;

    public function __construct() {
        FacebookCapiViewContent::setEventId();

		add_action('rest_api_init', array($this, 'register_rest_api'));
        add_action('wp_head', array(__CLASS__, 'runServerEvent'));
        add_action('wp_footer', array(__CLASS__, 'renderPixelCode'));
    }

	public function register_rest_api(){
		register_rest_route('fb/v1', 'viewContent',
			array(
				'methods' => 'POST',
				'callback' => array(__CLASS__, 'runRestRequest'),
				'permission_callback' => '__return_true'
			)
		);
	}

    public static function renderPixelCode() {
        $terms = get_terms('kategorie-sukcesow');
        $slugsOfTerms = array();
        foreach ($terms as $term){
            $slugsOfTerms[] = $term->slug;
        }
        if( ! is_tax('kategorie-sukcesow',$slugsOfTerms) && ! is_page( 'nasze-sukcesy' ) ) return;
        ?>
        <script>
            fbq('track', 'ViewContent', null, {eventID: '<?php echo FacebookCapiViewContent::getEventId(); ?>'})
        </script>
        <?php
    }

    public static function runServerEvent() {
        $terms = get_terms('kategorie-sukcesow');
        $slugsOfTerms = array();
        foreach ($terms as $term){
            $slugsOfTerms[] = $term->slug;
        }
        if( ! is_tax('kategorie-sukcesow',$slugsOfTerms) && ! is_page( 'nasze-sukcesy' ) ) return;

        $access_token = FacebookCapiSettings::getAccessToken();
        $pixel_id = FacebookCapiSettings::getPixelId();

        $api = Api::init(null, null, $access_token);
        $api->setLogger(new CurlLogger());

        $fbp = !empty($_GET['_fbp'])    ?$_GET['_fbp']      :null;
        $fbc = !empty($_GET['SITEFBC']) ?$_GET['SITEFBC']   :null;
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
            ->setFbc($fbc)
            ->setFbp($fbp);

        $eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        $event = (new Event())
            ->setEventName('ViewContent')
            ->setEventTime(time())
            ->setEventSourceUrl($eventSourceUrl)
            ->setUserData($user_data)
            ->setEventId(FacebookCapiViewContent::getEventId())
            ->setActionSource(ActionSource::WEBSITE);

        $events = array();
        array_push($events, $event);

        $request = (new EventRequest($pixel_id))
            ->setEvents($events);

        if(FacebookCapiSettings::getMyIpForTesting() === $_SERVER['REMOTE_ADDR'] && FacebookCapiSettings::isTestingOn() === true){
            $request->setTestEventCode( FacebookCapiSettings::getTestKey() );
        }

        $response = $request->execute();
    }

    /**
     * @return mixed
     */
    public static function getEventId()
    {
        return self::$eventId;
    }

    public static function setEventId(): void
    {
        self::$eventId = time().'.'.rand(1000000, 9999999);
    }



}
new FacebookCapiViewContent();
