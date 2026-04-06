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

class FacebookCapiCompleteRegistration {
    private static $eventId;
    private static $eventSourceUrl;
    private static $capi_ids;

    public function __construct() {
		//ACF Option page
		self::$capi_ids = get_field('capi_fb', 'option')['completeregistration_forms'] ?? array();

        add_action('wpcf7_submit', array(__CLASS__, 'runServerEvent'),30,2);
        add_action('wp_footer', array(__CLASS__, 'renderPixelCode'));
    }

    public static function renderPixelCode() {

        if(FacebookCapiSettings::is_robot()) return;

        FacebookCapiCompleteRegistration::setEventSourceUrl();
        ?>
        <script>
            document.addEventListener('customWPCF7Submit', function (response){
				console.log(response);
                if(response.detail.status === 'mail_sent' && [<?php echo implode( ",", self::$capi_ids ); ?>].indexOf(response.detail.contact_form_id) !== -1 ){
                    fbq('track', 'CompleteRegistration', {}, { eventID: response.detail.event.completeRegistration.eventId });
                }
            });
        </script>
        <?php
    }

    public static function runServerEvent($form, $result) {
        
        $submitFailed = $result['status'] !== 'mail_sent';
        if($submitFailed) return $result;
		if( ! in_array($result['contact_form_id'], self::$capi_ids) ) return $result;

        //EventId need to be reset every runServerEvent
        FacebookCapiCompleteRegistration::setEventId();

        new User(array(
            'email' => $_POST['email-123'] ?? null,
            'tel' => $_POST['tel-123'] ?? null,
            'fname' => $_POST['name-123'] ?? null
        ));

        $access_token = FacebookCapiSettings::getAccessToken();
        $pixel_id = FacebookCapiSettings::getPixelId();

        $api = Api::init(null, null, $access_token);
        $api->setLogger(new CurlLogger());

        $fbp = !empty($_GET['_fbp'])    ?$_GET['_fbp']      :null;
        $fbc = !empty($_GET['SITEFBC']) ?$_GET['SITEFBC']   :null;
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

        $event = (new Event())
            ->setEventId(FacebookCapiCompleteRegistration::getEventId())
            ->setEventName('CompleteRegistration')
            ->setEventTime(time())
            ->setEventSourceUrl(FacebookCapiCompleteRegistration::getEventSourceUrl())
            ->setUserData($user_data)
            ->setActionSource(ActionSource::WEBSITE);

        $events = array();
        array_push($events, $event);

        $request = (new EventRequest($pixel_id))
            ->setEvents($events);

        if(FacebookCapiSettings::getMyIpForTesting() === $_SERVER['REMOTE_ADDR'] && FacebookCapiSettings::isTestingOn() === true){
            $request->setTestEventCode( FacebookCapiSettings::getTestKey() );
        }

        $response = $request->execute();

        //override contact form 7 response with eventId
        add_action( 'wpcf7_feedback_response', array(__CLASS__, 'addEventIdForPixel'), 30, 2);

        return $result;
    }

    public static function addEventIdForPixel($response, $result){
        $response['event']['completeRegistration']['eventId'] = FacebookCapiCompleteRegistration::getEventId();
        return $response;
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

    /**
     * @return mixed
     */
    public static function getEventSourceUrl()
    {
        return self::$eventSourceUrl;
    }

    /**
     * @param mixed $eventSourceUrl
     */
    public static function setEventSourceUrl(): void
    {
        self::$eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";
    }



}
new FacebookCapiCompleteRegistration();
