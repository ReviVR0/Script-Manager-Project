<?php
class Script {
    protected $userId;
    protected $name;
    protected $json;
    protected $gameType;

    public function __construct($userId, $name, $json, $gameType = 'Full'){
        $this->userId = $userId;
        $this->name = $name;
        $this->json = $json;
        $this->gameType = in_array($gameType, ['Full','Teensyville']) ? $gameType : 'Full';
    }

    public function saveDB($db){
        if(trim($this->json) === "" || json_decode($this->json) === null) return false;
        $name = $db->protect_string($this->name);
        $json = $db->protect_string($this->json);
        $gameType = $db->protect_string($this->gameType);
        $sql = "INSERT INTO scripts (userId, name, script_json, game_type) 
                VALUES ($this->userId, '$name', '$json', '$gameType')";
        return $db->insert($sql);
    }

    public static function download($db, $userId, $scriptId) {
        $script = self::getById($db, $scriptId, $userId);
        if (!$script) return false;

        if(json_decode($script->script_json) === null) return false;

        $filename = preg_replace('/[^a-zA-Z0-9_-]/', '_', $script->name) . ".json";
        header('Content-Type: application/json; charset=utf-8');
        header('Content-Disposition: attachment; filename="'.$filename.'"');
        header('Content-Length: ' . mb_strlen($script->script_json, '8bit'));
        self::markUsed($db, $scriptId, $userId);
        echo $script->script_json;
        return true;
    }


   public static function getUserScripts(
        $db,
        $userId,
        $minChars = null,
        $maxChars = null,
        $filterChar = null,
        $sort = 'last_used',
        $filterGameType = null
    ): array {

        $sql = "SELECT * FROM scripts WHERE userId=" . (int)$userId;

        if ($filterGameType !== null && in_array($filterGameType, ['Full','Teensyville'])) {
            $sql .= " AND game_type='" . $db->protect_string($filterGameType) . "'";
        }

        $result = $db->getMysqli()->query($sql);
        if (!$result) return [];

        $scripts = [];

        while ($row = $result->fetch_object()) {
            $data = json_decode($row->script_json, true);
            if (!is_array($data)) continue;

            $chars = array_filter($data, fn($c) => isset($c['id']) && $c['id'] !== '_meta');
            $countChars = count($chars);

            if ($minChars !== null && $countChars < $minChars) continue;
            if ($maxChars !== null && $countChars > $maxChars) continue;

            if ($filterChar !== null) {
                $required = array_map('strtolower', array_map('trim', explode(',', $filterChar)));
                $present  = array_map(fn($c) => strtolower($c['id']), $chars);

                foreach ($required as $req) {
                    if (!in_array($req, $present)) {
                        continue 2;
                    }
                }
            }

            $scripts[] = [
                'id'         => (int)$row->id,
                'name'       => $row->name,
                'game_type'  => $row->game_type,
                'countChars' => $countChars,
                'json'       => $chars,
                'last_used'  => $row->last_used_at
            ];
        }

        usort($scripts, function($a, $b) use ($sort) {
            $toTimestamp = function($value) {
                if (empty($value)) {
                    return 0;
                }
                $time = strtotime($value);
                return ($time === false) ? 0 : $time;
            };

            return match($sort) {
                'name_asc'   => strcmp($a['name'], $b['name']),
                'name_desc'  => strcmp($b['name'], $a['name']),
                'chars_asc'  => $a['countChars'] <=> $b['countChars'],
                'chars_desc' => $b['countChars'] <=> $a['countChars'],
                default      => $toTimestamp($b['last_used']) <=> $toTimestamp($a['last_used'])
            };
        });

        return $scripts;
    }


    public static function deleteScript($db, $id, $userId){
        $id = (int)$id;
        $userId = (int)$userId;
        $sql = "DELETE FROM scripts WHERE id=$id AND userId=$userId";
        return $db->delete($sql);
    }

    public static function markUsed($db, $scriptId, $userId){
        $scriptId = (int)$scriptId;
        $userId   = (int)$userId;
        $sql = "UPDATE scripts SET last_used_at = NOW() WHERE id=$scriptId AND userId=$userId";
        $db->getMysqli()->query($sql);
    }

    public static function getById($db, $scriptId, $userId){
        $scriptId = (int)$scriptId;
        $userId = (int)$userId;
        $sql = "SELECT * FROM scripts WHERE id=$scriptId AND userId=$userId";
        $result = $db->getMysqli()->query($sql);
        if($result && $result->num_rows === 1){
            $row = $result->fetch_object();
            $result->close();
            return $row;
        }
        return null;
    }
    public function updateDB($db, $scriptId){
        if(trim($this->json) === "" || json_decode($this->json) === null) return false;

        $scriptId = (int)$scriptId;
        $name = $db->protect_string($this->name);
        $json = $db->protect_string($this->json);
        $gameType = $db->protect_string($this->gameType);

        $sql = "UPDATE scripts 
                SET name='$name',
                    script_json='$json',
                    game_type='$gameType'
                WHERE id=$scriptId AND userId={$this->userId}";

        return $db->getMysqli()->query($sql);
    }

    public static function validateFilters($params) {
        $errors = [];
        
        if (isset($params['minChars']) && $params['minChars'] !== '') {
            if (!filter_var($params['minChars'], FILTER_VALIDATE_INT) || (int)$params['minChars'] < 0) {
                $errors[] = "Minimalna liczba postaci musi być liczbą całkowitą ≥ 0";
            }
        }
        
        if (isset($params['maxChars']) && $params['maxChars'] !== '') {
            if (!filter_var($params['maxChars'], FILTER_VALIDATE_INT) || (int)$params['maxChars'] < 0) {
                $errors[] = "Maksymalna liczba postaci musi być liczbą całkowitą ≥ 0";
            }
        }
        
        $minChars = (isset($params['minChars']) && filter_var($params['minChars'], FILTER_VALIDATE_INT) !== false) ? (int)$params['minChars'] : null;
        $maxChars = (isset($params['maxChars']) && filter_var($params['maxChars'], FILTER_VALIDATE_INT) !== false) ? (int)$params['maxChars'] : null;
        
        if ($minChars !== null && $maxChars !== null && $minChars > $maxChars) {
            $errors[] = "Minimalna liczba postaci nie może być większa niż maksymalna";
        }
        
        return $errors;
    }
}
?>
