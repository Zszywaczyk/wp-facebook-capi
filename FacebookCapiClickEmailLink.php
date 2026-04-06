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

class FacebookCapiClickEmailLink {

    public function __construct() {
        add_action('wp_footer', array(__CLASS__, 'renderPixelCode'));
    }

    public static function renderPixelCode() {
        if(FacebookCapiSettings::is_robot()) return;
        ?>
        <script>
			var contact;
            document.querySelectorAll('a[href^="mailto:"]').forEach(function(el){
                el.addEventListener('click', function(){
                    contact = {
                        eventID: Math.floor(Date.now()/1000)+'.'+(Math.floor(Math.random() * 9999999) + 1000000),
                    }
                    fbq('trackCustom', 'ClickEmailLink', {}, { eventID: contact.eventID });

                    jQuery.ajax( {
                        url: 'https://<?php echo $_SERVER['SERVER_NAME']; ?>/wp-json/fb/v1/clickEmailLink/',
                        method: 'POST',
                        data:{
                            'event_id': contact.eventID,
							'event_source_url': window.location.href,
                        }
                    } ).done( function ( response ) {
                        //console.log( response );
                    } );

                });
            });
        </script>
        <?php
    }

    public function runServerEvent() {
        //server can be found in FacebookCapiRest.php
    }

}
new FacebookCapiClickEmailLink();
