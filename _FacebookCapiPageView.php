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

class FacebookCapiPageView {
    private static $eventId;
    private static $user;

    public function __construct() {
        //if(FacebookCapiSettings::getMyIpForTesting() !== $_SERVER['REMOTE_ADDR']){ return; }

        FacebookCapiPageView::setEventId();

        add_action('wp_head', array(__CLASS__, 'runServerEvent'));
        add_action('wp_head', array(__CLASS__, 'renderPixelCode'));
    }

    public static function renderPixelCode() {
        if(FacebookCapiSettings::is_robot()) return;
		if($_SERVER['REMOTE_ADDR'] === '127.0.0.1') {
			echo "<script> console.log('";
			echo time();
			echo "')</script>";
		}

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
            fbq( 'track', 'PageView', {}, {eventID: '<?php echo FacebookCapiPageView::getEventId(); ?>'} );
        </script>
        <noscript><img height="1" width="1" style="display:none"
                       src="https://www.facebook.com/tr?id=<?php echo FacebookCapiSettings::getPixelId(); ?>&ev=PageView&noscript=1"
            /></noscript>
        <!--/ Facebook Pixel -->
        <?php
    }

    public static function runServerEvent() {
        if(FacebookCapiSettings::is_robot()) return;

        if( (!isset($_COOKIE['_fbc']) || empty($_COOKIE['_fbc'])) && (isset($_GET['fbclid'])) && (!empty($_GET['fbclid'])) ){
            $siteFbc = 'fb.1.'.time().'.'.$_GET['fbclid'];
            setcookie('SITEFBC', $siteFbc, strtotime("+3 months"), '/');
            $_COOKIE['SITEFBC'] = $siteFbc;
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

        $user_data = (new UserData())
            ->setEmail(User::$email)
            ->setPhone(User::$tel)
            ->setFirstName(User::$fname)
            ->setClientIpAddress($_SERVER['REMOTE_ADDR'])
            ->setClientUserAgent($_SERVER['HTTP_USER_AGENT'])
            ->setExternalId(User::$externalId)
            ->setFbp($fbp)
            ->setFbc($fbc);

        $eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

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

        $response = $request->execute();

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
