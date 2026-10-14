<?php
class Employee
{
    private $conn;

    public function __construct($conn)
    {
        $this->conn = $conn;
    }

    public function getByUsername($username)
    {
        $sql = "
            SELECT EmployeeID, last_name, first_name, username, password, role
            FROM employee
            WHERE username = :username
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            "username" => $username
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function getById($employeeId)
    {
        $sql = "
            SELECT EmployeeID, username, role
            FROM employee
            WHERE EmployeeID = :id
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            "id" => $employeeId
        ]);

        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function countAll()
    {
        $sql = "SELECT COUNT(*) FROM employee";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute();

        return (int) $stmt->fetchColumn();
    }

    public function resetPassword($employeeId, $newPassword)
    {
        $sql = "
            UPDATE employee
            SET password = :password
            WHERE EmployeeID = :id
        ";

        $stmt = $this->conn->prepare($sql);

        return $stmt->execute([
            "password" => password_hash($newPassword, PASSWORD_DEFAULT),
            "id" => $employeeId
        ]);
    }

    public function hasAdmissions($employeeId)
    {
        $sql = "
            SELECT COUNT(*)
            FROM admission
            WHERE EmployeeID = :id
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            "id" => $employeeId
        ]);

        return $stmt->fetchColumn() > 0;
    }

    public function delete($employeeId)
    {
        $sql = "
            DELETE FROM employee
            WHERE EmployeeID = :id
              AND role <> 'admin'
        ";

        $stmt = $this->conn->prepare($sql);
        $stmt->execute([
            "id" => $employeeId
        ]);

        return $stmt->rowCount() > 0;
    }
}
?>