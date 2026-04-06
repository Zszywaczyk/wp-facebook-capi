<?php
namespace Integration\Facebook\Model;

class User
{
    private $passpharse = 'YOUR_ENCRYPTION_PASSPHRASE_HERE';
    private $cipher_algo = 'aes-128-ctr';
    private $iv;

    public static $externalId;
    public static $fname;
    public static $email;
    public static $tel;

    public function __construct(array $userData = null)
    {
        $this->getUserCookies(); // first check if cookie already exist, and if so then get all data from cookie
        if(isset($userData)){ // second override older data from cookie with new ($userData), if userData element is empty then leave from cookie if exist
            self::$fname    = $userData['fname']   ?? self::$fname;
            self::$email    = $userData['email']   ?? self::$email;
            self::$tel      = $userData['tel']     ?? self::$tel;
            $this->setUserCookie();
        }
    }

    private function encryptUserData():string{
        $serializedData = serialize(array(
            'fname' => self::$fname ?? null,
            'email' => self::$email ?? null,
            'tel'   => self::$tel   ?? null
        ));
        return openssl_encrypt($serializedData, $this->cipher_algo, $this->passpharse, 0, $this->iv);
    }

    private function decryptUserData($encryptedData):string{
        return openssl_decrypt($encryptedData, $this->cipher_algo, $this->passpharse,0,$this->iv);
    }

    private function setUserCookie(){
        $encrypted = $this->encryptUserData();
        setcookie('USERDATA', $encrypted, time()+14*24*3600, '/');
        $_COOKIE['USERDATA'] = $encrypted;
    }

    private function getUserCookies(){
        if(isset($_COOKIE['USERID2'])){
            self::$externalId = $_COOKIE['USERID2'];
        }
        else{
            self::$externalId = 'user'.time().'.'.rand(1000000, 9999999).'.'.rand(1000000, 9999999);
            setcookie('USERID2', self::$externalId, time()+14*24*3600, '/');
            $_COOKIE['USERID2'] = self::$externalId;
        }

        $this->iv = substr(self::$externalId, -16);
        if(isset($_COOKIE['USERDATA'])){
            $userData = unserialize($this->decryptUserData($_COOKIE['USERDATA']));
            self::$fname    = $userData['fname']   ?? null;
            self::$email    = $userData['email']   ?? null;
            self::$tel      = $userData['tel']     ?? null;
        }
    }

    public static function getUserData():array{
        return array(
            'fname' => self::$fname ?? null,
            'email' => self::$email ?? null,
            'tel'   => self::$tel   ?? null
        );
    }

    public static function getUserDataForPixel(){
        $userDataString =
            (!empty(self::$externalId)? "'external_id': '".self::$externalId."'":'').
            (!empty(self::$email)? ", 'em': '".self::$email."'":'').
            (!empty(self::$fname)? ", 'fn': '".self::$fname."'":'').
            (!empty(self::$tel)? ", 'ph': '".self::$tel."'":'');

        return $userDataString;
    }

}
new User();