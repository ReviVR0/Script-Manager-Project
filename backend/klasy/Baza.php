<?php
class Baza {
    private $mysqli;
    public function __construct($serwer, $user, $pass, $baza) {
        $this->mysqli = new mysqli($serwer, $user, $pass, $baza);
        if ($this->mysqli->connect_errno) {
            printf("Błąd połączenia z bazą: %s\n", $this->mysqli->connect_error);
            exit();
        }
        $this->mysqli->set_charset("utf8");
    }

    function __destruct() {
        $this->mysqli->close();
    }

    public function delete($sql) {
        return $this->mysqli->query($sql);
    }

    public function insert($sql) {
        if( $this->mysqli->query($sql)) return true; else return false;
    }

    public function getMysqli() {
        return $this->mysqli;
    }

    public function selectUser($login, $passwd, $tabela) {
        $id = -1;
        $login = $this->protect_string($login);
        $tabela = $this->protect_string($tabela); 
        $sql = "SELECT * FROM $tabela WHERE userName='$login'";
        if ($result = $this->mysqli->query($sql)) {
            if ($result->num_rows === 1) {
                $row = $result->fetch_object();
                $hash = $row->passwd;
                if (password_verify($passwd, $hash)) {
                    $id = $row->id;
                }
            }
            $result->close();
        }
        return $id; 
    }

    public function protect_string($str) {
        return $this->mysqli->real_escape_string($str);
    }

    public function protect_int($nmb) {
        return (int)$nmb;
    }
}
?>
