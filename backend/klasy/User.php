<?php
class User {
    protected $userName;
    protected $passwd;
    
    const USERNAME_PATTERN = '/^[A-Za-z0-9]{5,}$/';
    const PASSWORD_PATTERN = '/^(?=.*[A-Za-z])(?=.*\d)[A-Za-z\d]{5,}$/';

    function __construct($userName, $passwd){
        $this->userName = $userName;
        $this->passwd = password_hash($passwd, PASSWORD_DEFAULT);
    }

    public function saveDB($db) {
        $sql = "INSERT INTO users (userName, passwd) VALUES ('$this->userName', '$this->passwd')";
        return $db->insert($sql);
    }
    
    public function isValid() {
        return !empty($this->userName) && !empty($this->passwd);
    }
    
    public static function validateUsername($name) {
        return preg_match(self::USERNAME_PATTERN, $name) === 1;
    }
    
    public static function validatePassword($pass) {
        return preg_match(self::PASSWORD_PATTERN, $pass) === 1;
    }
}
?>
