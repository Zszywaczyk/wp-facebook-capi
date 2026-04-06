<?php

namespace Integration\Facebook;

defined('ABSPATH') or die('Direct access not allowed');
if(!class_exists('FacebookWordpressOptions')) return;

use FacebookPixelPlugin\Core\FacebookWordpressOptions;

class FacebookCapiSettings{
    public static function getAccessToken(){
        return 'YOUR_ACCESS_TOKEN_HERE';
    }
    public static function getPixelId(){
        return 'YOUR_PIXEL_ID_HERE';
    }
	public static function getRestUrl(){
		return get_site_url().'/wp-json/fb/v1/';
	}
    public static function getTestKey(){
        return 'YOUR_TEST_CODE';
    }
    public static function isTestingOn(){
        return true;
    }
    public static function is_robot(): bool{
        return !(is_home() || is_front_page() || is_singular() || is_archive() || is_search());
    }
    public static function getExternalId(){
        return 'user'.time().'.'.rand(1000000, 9999999).'.'.rand(1000000, 9999999);
    }
    public static function getMyIpForTesting(){
        return '127.0.0.1';
    }

}