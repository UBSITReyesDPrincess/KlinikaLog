<?php
class Admission
{
    const STATUSES = ["open", "under_review", "referred", "resolved"];

    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    private const BASE = "SELECT a.AdmissionID, a.PatientID, a.admitted_at, a.sickness, a.notes,
                    a.temperature, a.weight, a.height, a.status,
                    DATEDIFF(CURDATE(), DATE(a.admitted_at)) AS days_open,
                    p.last_name, p.first_name, p.grade_level, p.section,
                    CONCAT(e.last_name, ', ', e.first_name) AS recorded_by, e.role AS recorded_role,
                    CONCAT(r.last_name, ', ', r.first_name) AS reviewer
             FROM admission a
             JOIN patient p ON p.PatientID = a.PatientID
             LEFT JOIN employee e ON e.EmployeeID = a.EmployeeID
             LEFT JOIN employee r ON r.EmployeeID = a.reviewed_by ";

    public function countByStatus(): array
    {
        $counts = array_fill_keys(self::STATUSES, 0);
        $rows = $this->pdo->query("SELECT status, COUNT(*) AS n FROM admission GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
        foreach($rows as $r){ $counts[$r["status"]] = (int) $r["n"]; }
        return $counts;
    }

    public function countToday(): int
    {
        return (int) $this->pdo->query("SELECT COUNT(*) FROM admission WHERE DATE(admitted_at) = CURDATE()")->fetchColumn();
    }

    // Oldest first. $statuses is a list of valid status values.
    public function getByStatus(array $statuses, int $limit = 200): array
    {
        $statuses = array_values(array_intersect($statuses, self::STATUSES));
        if(!$statuses){ return []; }
        $marks = implode(",", array_fill(0, count($statuses), "?"));
        $st = $this->pdo->prepare(self::BASE . "WHERE a.status IN ($marks) ORDER BY a.admitted_at ASC LIMIT " . (int) $limit);
        $st->execute($statuses);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    // Everything, newest first. Optional status filter and "today only".
    public function getAll(string $status = "", bool $todayOnly = false): array
    {
        $where = [];
        $params = [];
        if($status !== "" && in_array($status, self::STATUSES, true)){
            $where[] = "a.status = :s";
            $params[":s"] = $status;
        }
        if($todayOnly){ $where[] = "DATE(a.admitted_at) = CURDATE()"; }
        $sql = self::BASE . ($where ? "WHERE " . implode(" AND ", $where) . " " : "") . "ORDER BY a.admitted_at DESC";
        $st = $this->pdo->prepare($sql);
        $st->execute($params);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id)
    {
        $st = $this->pdo->prepare(self::BASE . "WHERE a.AdmissionID = :id");
        $st->execute([":id" => $id]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    // Other visits of the same student (for the case page).
    public function getOtherVisits(int $patientId, int $exceptId): array
    {
        $st = $this->pdo->prepare("SELECT AdmissionID, admitted_at, sickness, status FROM admission
                                   WHERE PatientID = :p AND AdmissionID <> :a ORDER BY admitted_at DESC");
        $st->execute([":p" => $patientId, ":a" => $exceptId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function create(int $patientId, int $employeeId, string $sickness, ?float $temp, ?float $weight, ?float $height, string $notes = ""): int
    {
        $st = $this->pdo->prepare("INSERT INTO admission
                (PatientID, EmployeeID, admitted_at, sickness, notes, temperature, weight, height, status)
                VALUES (:p, :e, NOW(), :s, :n, :t, :w, :h, 'open')");
        $st->execute([":p" => $patientId, ":e" => $employeeId, ":s" => $sickness, ":n" => $notes,
                      ":t" => $temp, ":w" => $weight, ":h" => $height]);
        return (int) $this->pdo->lastInsertId();
    }

    public function saveDecision(int $id, string $status, int $employeeId): void
    {
        $st = $this->pdo->prepare("UPDATE admission SET status = :s, reviewed_by = :e WHERE AdmissionID = :id");
        $st->execute([":s" => $status, ":e" => $employeeId, ":id" => $id]);
    }
}