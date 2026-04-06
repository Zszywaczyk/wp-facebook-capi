<?php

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
use Integration\Facebook\FacebookCapiSettings;
use Integration\Facebook\Model\User;

add_action('rest_api_init', function (){
    register_rest_route('fb/v1', 'contact',
        array(
            'methods' => 'POST',
            'callback' => 'contactPOST',
            'permission_callback' => '__return_true'
        )
    );
});

function contactPOST(WP_REST_Request $requestData){
    $parameters = $requestData->get_params();
    $eventId = $requestData['event_id'];
	$eventSourceUrl = $requestData['event_source_url'];
    if(!preg_match('/^[0-9]{9,11}\.[0-9]{7,8}$/', $eventId)){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 1',
        ),403);
    }
	//1671460189.10894789
    if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($requestData->get_header('referer'))))){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 2',
        ),403);
    }
    if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($eventSourceUrl)))){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 3',
        ),403);
    }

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

    //$eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

    $event = (new Event())
        ->setEventName('Contact')
        ->setEventTime(time())
        ->setEventSourceUrl($eventSourceUrl)
        ->setUserData($user_data)
        ->setEventId($eventId)
        ->setActionSource(ActionSource::WEBSITE);

    $events = array();
    array_push($events, $event);

    $request = (new EventRequest($pixel_id))
        ->setEvents($events);

    if(FacebookCapiSettings::getMyIpForTesting() === $_SERVER['REMOTE_ADDR'] && FacebookCapiSettings::isTestingOn() === true){
        $request->setTestEventCode( FacebookCapiSettings::getTestKey() );
    }

    $response = $request->execute();
    
    $res = new WP_REST_Response();
    $res->set_status(200);
	$res->set_data($eventSourceUrl);

    return ['req' => $res];
}

add_action('rest_api_init', function (){
    register_rest_route('fb/v1', 'clickPhoneLink',
        array(
            'methods' => 'POST',
            'callback' => 'clickPhoneLinkPOST',
            'permission_callback' => '__return_true'
        )
    );
});
function clickPhoneLinkPOST(WP_REST_Request $requestData){
    $parameters = $requestData->get_params();
    $eventId = $requestData['event_id'];
	$eventSourceUrl = $requestData['event_source_url'];
    if(!preg_match('/^[0-9]{9,11}\.[0-9]{7,8}$/', $eventId)){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 1',
        ),403);
    }
	//1671460189.10894789
    if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($requestData->get_header('referer'))))){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 2',
        ),403);
    }
    if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($eventSourceUrl)))){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 3',
        ),403);
    }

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

    //$eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

    $event = (new Event())
        ->setEventName('ClickPhoneLink')
        ->setEventTime(time())
        ->setEventSourceUrl($eventSourceUrl)
        ->setUserData($user_data)
        ->setEventId($eventId)
        ->setActionSource(ActionSource::WEBSITE);

    $events = array();
    array_push($events, $event);

    $request = (new EventRequest($pixel_id))
        ->setEvents($events);

    if(FacebookCapiSettings::getMyIpForTesting() === $_SERVER['REMOTE_ADDR'] && FacebookCapiSettings::isTestingOn() === true){
        $request->setTestEventCode( FacebookCapiSettings::getTestKey() );
    }

    $response = $request->execute();
    
    $res = new WP_REST_Response();
    $res->set_status(200);
	$res->set_data($eventSourceUrl);

    return ['req' => $res];
}

add_action('rest_api_init', function (){
    register_rest_route('fb/v1', 'clickEmailLink',
        array(
            'methods' => 'POST',
            'callback' => 'clickEmailLinkPOST',
            'permission_callback' => '__return_true'
        )
    );
});
function clickEmailLinkPOST(WP_REST_Request $requestData){
    $parameters = $requestData->get_params();
    $eventId = $requestData['event_id'];
	$eventSourceUrl = $requestData['event_source_url'];
    if(!preg_match('/^[0-9]{9,11}\.[0-9]{7,8}$/', $eventId)){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 1',
        ),403);
    }
	//1671460189.10894789
    if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($requestData->get_header('referer'))))){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 2',
        ),403);
    }
    if(!preg_match('/^https:\/\/example\.com\/[A-Za-z0-9\-\._~:\/\?#\[\]@!$&\'\(\)\*\+,;\=]*$/', esc_attr( esc_url($eventSourceUrl)))){
        return new \WP_REST_Response(array(
            'response' => 'access denied. code: 3',
        ),403);
    }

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

    //$eventSourceUrl = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

    $event = (new Event())
        ->setEventName('ClickEmailLink')
        ->setEventTime(time())
        ->setEventSourceUrl($eventSourceUrl)
        ->setUserData($user_data)
        ->setEventId($eventId)
        ->setActionSource(ActionSource::WEBSITE);

    $events = array();
    array_push($events, $event);

    $request = (new EventRequest($pixel_id))
        ->setEvents($events);

    if(FacebookCapiSettings::getMyIpForTesting() === $_SERVER['REMOTE_ADDR'] && FacebookCapiSettings::isTestingOn() === true){
        $request->setTestEventCode( FacebookCapiSettings::getTestKey() );
    }

    $response = $request->execute();
    
    $res = new WP_REST_Response();
    $res->set_status(200);
	$res->set_data($eventSourceUrl);

    return ['req' => $res];
}