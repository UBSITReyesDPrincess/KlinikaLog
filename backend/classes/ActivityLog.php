<?php
    class ActivityLog{
        function __construct(private PDO $pdo){}

        // Called by every role (login.php, logout.php, medical, non-medical, admin).
        public function log($username, $action){
            $insert = "INSERT INTO activity_log(username, action) VALUES(:username, :action)";
            $prep = $this->pdo->prepare($insert);
            return $prep->execute([
                ":username" => $username,
                ":action"   => $action,
            ]);
        }

        public function getAll(){
            $select = "SELECT created_at, username, action
                    FROM activity_log
                    ORDER BY created_at DESC, LogID DESC";
            $prep = $this->pdo->prepare($select);
            $prep->execute();
            return $prep->fetchAll(PDO::FETCH_ASSOC);
        }

        public function getRecent($limit){
            $select = "SELECT created_at, username, action
                    FROM activity_log
                    ORDER BY created_at DESC, LogID DESC
                    LIMIT :limit";
            $prep = $this->pdo->prepare($select);
            $prep->bindValue(":limit", (int) $limit, PDO::PARAM_INT);
            $prep->execute();
            return $prep->fetchAll(PDO::FETCH_ASSOC);
        }

        // full_name and role come back NULL when the username has no employee row
        // (the config admin, or an employee that was deleted later). The page decides the label.
        public function getLoginsToday(){
            $select = "SELECT a.created_at, a.username,
                        CONCAT(e.last_name, ', ', e.first_name) AS full_name,
                        e.role AS role
                    FROM activity_log a
                    LEFT JOIN employee e ON e.username = a.username
                    WHERE a.action = 'Logged in'
                      AND DATE(a.created_at) = CURDATE()
                    ORDER BY a.created_at DESC, a.LogID DESC";
            $prep = $this->pdo->prepare($select);
            $prep->execute();
            return $prep->fetchAll(PDO::FETCH_ASSOC);
        }

        public function countLoginsToday(){
            $select = "SELECT COUNT(*) FROM activity_log
                    WHERE action = 'Logged in'
                      AND DATE(created_at) = CURDATE()";
            $prep = $this->pdo->prepare($select);
            $prep->execute();
            return (int) $prep->fetchColumn();
        }

        // "Today" according to the database, so the page title always matches the query above.
        public function getToday(){
            $prep = $this->pdo->prepare("SELECT CURDATE()");
            $prep->execute();
            return $prep->fetchColumn();
        }
    }
