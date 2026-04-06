<?php
/**
 * Documentation:
 * @link https://developers.facebook.com/docs/marketing-api/conversions-api/get-started
 * @link https://developers.facebook.com/docs/facebook-pixel/get-started
 * @link https://developers.facebook.com/docs/marketing-apis/overview
 **/

require_once get_template_directory().'/integration/facebook' . '/vendor/autoload.php';
require_once get_template_directory().'/integration/facebook' . '/model/User.php';
$files = array( 'Settings', 'PageView', 'ViewContent', 'Contact', 'ClickPhoneLink', 'ClickEmailLink', 'REST', 'Lead', 'CompleteRegistration', 'SignUpToCourse' );

foreach ($files as $file){
    include_once get_template_directory().'/integration/facebook/FacebookCapi'.$file.'.php';
}