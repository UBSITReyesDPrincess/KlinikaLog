<?php
class ActivityLog
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function log($username, $action)
    {
        $sql = "
            INSERT INTO activity_log (username, action)
            VALUES (:username, :action)
        ";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            "username" => $username,
            "action" => $action
        ]);
    }

    public function getAll()
    {
        $sql = "
            SELECT created_at, username, action
            FROM activity_log
            ORDER BY created_at DESC, LogID DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getRecent($limit)
    {
        $sql = "
            SELECT created_at, username, action
            FROM activity_log
            ORDER BY created_at DESC, LogID DESC
            LIMIT :limit
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLoginsToday()
    {
        $sql = "
            SELECT
                a.created_at,
                a.username,
                COALESCE(CONCAT(e.last_name, ', ', e.first_name), 'Administrator') AS full_name,
                COALESCE(e.role, 'admin') AS role
            FROM activity_log a
            LEFT JOIN employee e ON e.username = a.username
            WHERE a.action = 'Logged in'
              AND DATE(a.created_at) = CURDATE()
            ORDER BY a.created_at DESC, a.LogID DESC
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function countLoginsToday()
    {
        $sql = "
            SELECT COUNT(*)
            FROM activity_log
            WHERE action = 'Logged in'
              AND DATE(created_at) = CURDATE()
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }
}
?>