<?php
    class Employee{
        // Roles an admin is allowed to hand out. "admin" is never assignable from the UI.
        public const STAFF_ROLES = ["medical", "non-medical"];

        function __construct(private PDO $pdo){}

        // ---------- used by login.php (keep these names) ----------

        public function getByUsername($username){
            $select = "SELECT EmployeeID, last_name, first_name, username, password, role
                    FROM employee WHERE username = :username";
            $prep = $this->pdo->prepare($select);
            $prep->execute([
                ":username" => $username,
            ]);
            return $prep->fetch(PDO::FETCH_ASSOC);
        }

        public function getById($id){
            $select = "SELECT EmployeeID, last_name, first_name, username, role
                    FROM employee WHERE EmployeeID = :id";
            $prep = $this->pdo->prepare($select);
            $prep->execute([
                ":id" => $id,
            ]);
            return $prep->fetch(PDO::FETCH_ASSOC);
        }

        // ---------- admin: read ----------

        // Everyone except admin accounts, for the Manage users table.
        public function getAllStaff(){
            $select = "SELECT EmployeeID, last_name, first_name, username, role
                    FROM employee WHERE role <> 'admin'
                    ORDER BY last_name, first_name";
            $prep = $this->pdo->prepare($select);
            $prep->execute();
            return $prep->fetchAll(PDO::FETCH_ASSOC);
        }

        public function countStaff(){
            $select = "SELECT COUNT(*) FROM employee WHERE role <> 'admin'";
            $prep = $this->pdo->prepare($select);
            $prep->execute();
            return (int) $prep->fetchColumn();
        }

        public function countAll(){
            $select = "SELECT COUNT(*) FROM employee";
            $prep = $this->pdo->prepare($select);
            $prep->execute();
            return (int) $prep->fetchColumn();
        }

        public function usernameExists($username){
            $select = "SELECT COUNT(*) FROM employee WHERE username = :username";
            $prep = $this->pdo->prepare($select);
            $prep->execute([
                ":username" => $username,
            ]);
            return $prep->fetchColumn() > 0;
        }

        // True if the employee is tied to any admission, either as the one who
        // recorded it (EmployeeID) or the one who reviewed it (reviewed_by).
        // Both columns are foreign keys to employee, so such an employee cannot be deleted.
        public function hasAdmissions($id){
            $select = "SELECT COUNT(*) FROM admission
                    WHERE EmployeeID = :recorded_by OR reviewed_by = :reviewed_by";
            $prep = $this->pdo->prepare($select);
            $prep->execute([
                ":recorded_by" => $id,
                ":reviewed_by" => $id,
            ]);
            return $prep->fetchColumn() > 0;
        }

        // ---------- admin: write ----------

        // phone_number is not collected by the new screens (column is nullable now).
        public function create($last_name, $first_name, $username, $password, $role){
            $insert = "INSERT INTO employee(last_name, first_name, username, password, role)
                    VALUES(:last_name, :first_name, :username, :password, :role)";
            $prep = $this->pdo->prepare($insert);
            return $prep->execute([
                ":last_name"  => $last_name,
                ":first_name" => $first_name,
                ":username"   => $username,
                ":password"   => password_hash($password, PASSWORD_DEFAULT),
                ":role"       => $role,
            ]);
        }

        // Username is not editable on purpose: activity_log points to people by username.
        public function update($last_name, $first_name, $role, $id){
            $update = "UPDATE employee SET last_name = :last_name, first_name = :first_name, role = :role
                    WHERE EmployeeID = :id AND role <> 'admin'";
            $prep = $this->pdo->prepare($update);
            return $prep->execute([
                ":last_name"  => $last_name,
                ":first_name" => $first_name,
                ":role"       => $role,
                ":id"         => $id,
            ]);
        }

        public function resetPassword($id, $new_password){
            $update = "UPDATE employee SET password = :password
                    WHERE EmployeeID = :id AND role <> 'admin'";
            $prep = $this->pdo->prepare($update);
            return $prep->execute([
                ":password" => password_hash($new_password, PASSWORD_DEFAULT),
                ":id"       => $id,
            ]);
        }

        // Returns true only if a row was really removed. Admin rows are never deleted.
        public function delete($id){
            $delete = "DELETE FROM employee WHERE EmployeeID = :id AND role <> 'admin'";
            $prep = $this->pdo->prepare($delete);
            $prep->execute([
                ":id" => $id,
            ]);
            return $prep->rowCount() > 0;
        }
    }
