<?php

namespace Integration\Facebook;

defined('ABSPATH') or die('Direct access not allowed');

require WP_PLUGIN_DIR.'/official-facebook-pixel' . '/vendor/autoload.php';

use FacebookAds\Api;
use FacebookAds\Logger\CurlLogger;
use FacebookAds\Object\ServerSide\ActionSource;
use FacebookAds\Object\ServerSide\Content;
use FacebookAds\Object\ServerSide\CustomData;
use FacebookAds\Object\ServerSide\DeliveryCategory;
use FacebookAds\Object\ServerSide\Event;
use FacebookAds\Object\ServerSide\EventRequest;
use FacebookAds\Object\ServerSide\UserData;

class FacebookCapiSearch {

    public function __construct() {
        add_action('wp_head', array(__CLASS__, 'runServerEvent'));
        add_action('wp_footer', array(__CLASS__, 'renderPixelCode'));
    }

    public function renderPixelCode() {
        if(!is_search() || !is_user_logged_in()) return;
        print "<p>a</p>";
    }

    public function runServerEvent() {
        if(!is_search() || !is_user_logged_in()) return;

        $access_token = FacebookCapiSettings::getAccessToken();
        $pixel_id = FacebookCapiSettings::getPixelId();

        $api = Api::init(null, null, $access_token);
        $api->setLogger(new CurlLogger());

        $user_data = (new UserData())
            ->setEmails(array('joe@eg.com'))
            ->setPhones(array('12345678901', '14251234567'))
            // It is recommended to send Client IP and User Agent for Conversions API Events.
            ->setClientIpAddress($_SERVER['REMOTE_ADDR'])
            ->setClientUserAgent($_SERVER['HTTP_USER_AGENT'])
            ->setFbc('fb.1.1554763741205.AbCdEfGhIjKlMnOpQrStUvWxYz1234567890')
            ->setFbp('fb.1.1558571054389.1098115397');

        $content = (new Content())
            ->setProductId('product123')
            ->setQuantity(1)
            ->setDeliveryCategory(DeliveryCategory::HOME_DELIVERY);

        $custom_data = (new CustomData())
            ->setContents(array($content))
            ->setCurrency('usd')
            ->setValue(123.45);

        $eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        $event = (new Event())
            ->setEventName('Search')
            ->setEventTime(time())
            ->setEventSourceUrl($eventSourceUrl)
            ->setUserData($user_data)
            ->setCustomData($custom_data)
            ->setActionSource(ActionSource::WEBSITE);

        $events = array();
        array_push($events, $event);

        $request = (new EventRequest($pixel_id))
            ->setTestEventCode('YOUR_TEST_CODE')
            ->setEvents($events);
        $response = $request->execute();
        echo "
        <script>
            console.log('$response');
        </script>
        ";
    }

}
new FacebookCapiSearch();
