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
/**
 * TODO: Requires to be writen with WP REST API. !!!!!!!!!!!!!!!!!
 * It is required if you want to use it.
 */
class FacebookCapiSearch {
    private static $eventId;

    public function __construct() {
        FacebookCapiSearch::setEventId();
        add_action('wp_head', array(__CLASS__, 'runServerEvent'));
        add_action('wp_footer', array(__CLASS__, 'renderPixelCode'));
    }

    public function renderPixelCode() {
        if( !is_search() ) return;
        ?>
        <script>
            let url = new URL(window.location);
            let searchParams = new URLSearchParams(url.search);
            fbq('track', 'Search', { search_string: searchParams.get('s') }, {eventID: '<?php echo FacebookCapiSearch::getEventId(); ?>'} );
        </script>
        <?php
    }

    public function runServerEvent() {
        if( !is_search() ) return;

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
            ->setFbp($fbp)
            ->setFbc($fbc);

        $custom_data = (new CustomData())
            ->setSearchString($_GET['s']);

        $eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        //$eventId = $this->eventId;
        $event = (new Event())
            ->setEventId(FacebookCapiSearch::getEventId())
            ->setEventName('Search')
            ->setEventTime(time())
            ->setEventSourceUrl($eventSourceUrl)
            ->setUserData($user_data)
            ->setCustomData($custom_data)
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
        self::$eventId = time().'.'.rand(1000000, 9999999);;
    }

}
new FacebookCapiSearch();
