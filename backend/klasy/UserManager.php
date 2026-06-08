<?php

class UserManager
{
    public function login($db, $loginInput, $passwdInput)
    {
        // walidacja loginu
        $login = filter_var($loginInput, FILTER_VALIDATE_REGEXP, [
            'options' => ['regexp' => '/^[A-Za-z0-9]{3,25}$/']
        ]);

        $passwd = $passwdInput;

        if (!$login || !$passwd) {
            return -1;
        }

        $login = $db->protect_string($login);

        $sql = "SELECT id, passwd FROM users WHERE userName='$login' LIMIT 1";
        $result = $db->getMysqli()->query($sql);

        if (!$result) {
            return -1;
        }

        if ($row = $result->fetch_assoc()) {

            if (password_verify($passwd, $row['passwd'])) {

                // zakładamy że session_start() jest już w controllerze
                $sessionId = session_id();
                $userId = (int)$row['id'];
                $date = date("Y-m-d H:i:s");

                // usuń stare wpisy sesji
                $db->delete("DELETE FROM logged_in_users WHERE sessionId='$sessionId'");
                $db->delete("DELETE FROM logged_in_users WHERE userId=$userId");

                // zapisz nową sesję
                $db->insert("
                    INSERT INTO logged_in_users (sessionId, userId, lastUpdate)
                    VALUES ('$sessionId', $userId, '$date')
                ");

                $result->close();
                return $userId;
            }
        }

        if ($result) {
            $result->close();
        }

        return -1;
    }

    public function logout($db)
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $sessionId = session_id();

        $db->delete("DELETE FROM logged_in_users WHERE sessionId='$sessionId'");

        $_SESSION = [];
        session_destroy();

        setcookie(session_name(), "", time() - 3600);

        return true;
    }

    public function getLoggedInUser($db, $sessionId)
    {
        $sessionId = $db->protect_string($sessionId);

        $sql = "SELECT userId FROM logged_in_users WHERE sessionId='$sessionId' LIMIT 1";
        $result = $db->getMysqli()->query($sql);

        if ($result && $result->num_rows === 1) {
            $row = $result->fetch_object();
            $result->close();
            return (int)$row->userId;
        }

        return -1;
    }

    public function userExists(Baza $db, string $userName): bool
    {
        $userName = $db->protect_string($userName);

        $sql = "SELECT id FROM users WHERE userName='$userName' LIMIT 1";
        $result = $db->getMysqli()->query($sql);

        $exists = ($result && $result->num_rows > 0);

        if ($result) {
            $result->close();
        }

        return $exists;
    }
}