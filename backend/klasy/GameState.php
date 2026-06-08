<?php

class GameState {
    public static function ensureTableExists($db) {
        $sql = "CREATE TABLE IF NOT EXISTS game_states (
            id INT NOT NULL AUTO_INCREMENT,
            userId INT NOT NULL,
            winning_team VARCHAR(100) NOT NULL,
            state_json TEXT NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(id),
            KEY userId (userId)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci";
        return $db->getMysqli()->query($sql);
    }

    public static function save($db, $userId, $stateJson, $winningTeam) {
        // Ensure table exists in case it is not yet created
        self::ensureTableExists($db);

        $userId = (int)$userId;
        $winningTeam = $db->protect_string($winningTeam);
        $stateJson = $db->protect_string($stateJson);

        $sql = "INSERT INTO game_states (userId, winning_team, state_json) VALUES ($userId, '$winningTeam', '$stateJson')";
        return $db->insert($sql);
    }

    public static function loadRoleTeamMap(string $path): array {
        if (!file_exists($path)) return [];
        $json = @file_get_contents($path);
        if (!$json) return [];
        $data = json_decode($json, true);
        if (!is_array($data)) return [];
        $map = [];
        foreach ($data as $item) {
            if (isset($item['id'], $item['team'])) {
                $map[$item['id']] = $item['team'];
            }
        }
        return $map;
    }

    public static function resolvePlayerAlignment(array $player, array $roleTeamMap): ?string {
        $alignmentIndex = isset($player['alignmentIndex']) ? (int)$player['alignmentIndex'] : 0;
        if ($alignmentIndex === 1) return 'good';
        if ($alignmentIndex === 2) return 'evil';

        // alignmentIndex == 0 => use role/char alignment
        $role = $player['role'] ?? $player['id'] ?? '';
        $role = strtolower($role);
        $team = $roleTeamMap[$role] ?? null;
        if ($team === null) return null;

        if (in_array($team, ['townsfolk', 'outsider'], true)) return 'good';
        if (in_array($team, ['demon', 'minion'], true)) return 'evil';

        // traveler or unknown
        return null;
    }

    public static function computeStats($db, $userId, string $roleTeamPath): array {
        $teamMap = self::loadRoleTeamMap($roleTeamPath);
        $states = self::getAllByUser($db, $userId);

        $playerStats = [];
        $editionStats = [];

        foreach ($states as $state) {
            $parsed = json_decode($state['state_json'], true);
            if (!is_array($parsed)) continue;

            $winner = strtolower($state['winning_team'] ?? '');
            $winnerSide = ($winner === 'good') ? 'good' : (($winner === 'evil') ? 'evil' : null);

            $editionId = $parsed['edition']['id'] ?? '';
            if ($editionId !== '') {
                if (!isset($editionStats[$editionId])) {
                    $editionStats[$editionId] = ['games' => 0, 'good_wins' => 0, 'evil_wins' => 0];
                }
                $editionStats[$editionId]['games']++;
                if ($winnerSide === 'good') $editionStats[$editionId]['good_wins']++;
                if ($winnerSide === 'evil') $editionStats[$editionId]['evil_wins']++;
            }

            $players = $parsed['players'] ?? [];
            if (!is_array($players)) continue;

            foreach ($players as $player) {
                if (!is_array($player)) continue;
                $name = $player['name'] ?? '';
                if ($name === '') continue;

                if (!isset($playerStats[$name])) {
                    $playerStats[$name] = [
                        'games' => 0,
                        'wins' => 0,
                        'deaths' => 0,
                        'roleCounts' => [],
                        'typeCounts' => []
                    ];
                }
                $playerStats[$name]['games']++;

                $role = strtolower($player['role'] ?? $player['id'] ?? '');
                if ($role !== '') {
                    $playerStats[$name]['roleCounts'][$role] = ($playerStats[$name]['roleCounts'][$role] ?? 0) + 1;
                }

                $roleType = $teamMap[$role] ?? 'unknown';
                $playerStats[$name]['typeCounts'][$roleType] = ($playerStats[$name]['typeCounts'][$roleType] ?? 0) + 1;

                $alignment = self::resolvePlayerAlignment($player, $teamMap);
                if ($alignment !== null && $winnerSide !== null && $alignment === $winnerSide) {
                    $playerStats[$name]['wins']++;
                }

                if (!empty($player['isDead'])) {
                    $playerStats[$name]['deaths']++;
                }
            }
        }

        foreach ($playerStats as &$stats) {
            $stats['winRate'] = $stats['games'] > 0 ? round(100 * $stats['wins'] / $stats['games'], 1) : 0;

            // determine most common role and type
            arsort($stats['roleCounts']);
            $stats['mostRole'] = key($stats['roleCounts']) ?: '';

            arsort($stats['typeCounts']);
            $stats['mostType'] = key($stats['typeCounts']) ?: '';
        }

        return ['players' => $playerStats, 'editions' => $editionStats];
    }

    public static function getAllByUser($db, $userId) {
        $userId = (int)$userId;
        $sql = "SELECT * FROM game_states WHERE userId=$userId ORDER BY created_at DESC";
        $result = $db->getMysqli()->query($sql);
        if (!$result) return [];

        $items = [];
        while ($row = $result->fetch_object()) {
            $items[] = [
                'id' => (int)$row->id,
                'winning_team' => $row->winning_team,
                'state_json' => $row->state_json,
                'created_at' => $row->created_at,
            ];
        }
        return $items;
    }

    public static function delete($db, $id, $userId) {
        $id = (int)$id;
        $userId = (int)$userId;
        $sql = "DELETE FROM game_states WHERE id=$id AND userId=$userId";
        return $db->delete($sql);
    }

    public static function getById($db, $id, $userId) {
        $id = (int)$id;
        $userId = (int)$userId;
        $sql = "SELECT * FROM game_states WHERE id=$id AND userId=$userId";
        $result = $db->getMysqli()->query($sql);
        if ($result && $result->num_rows === 1) {
            return $result->fetch_object();
        }
        return null;
    }

    public static function updateWinningTeam($db, $id, $userId, $winningTeam) {
        $id = (int)$id;
        $userId = (int)$userId;
        $winningTeam = $db->protect_string($winningTeam);
        $sql = "UPDATE game_states SET winning_team='$winningTeam' WHERE id=$id AND userId=$userId";
        return $db->getMysqli()->query($sql);
    }

}

