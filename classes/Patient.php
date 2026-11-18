<?php
class Patient
{
    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    public function getAll(): array
    {
        return $this->pdo->query("SELECT PatientID, last_name, first_name, grade_level, section
                                  FROM patient ORDER BY last_name, first_name")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function exists(int $id): bool
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM patient WHERE PatientID = :id");
        $st->execute([":id" => $id]);
        return (int) $st->fetchColumn() > 0;
    }

    public function nameExists(string $last, string $first): bool
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM patient WHERE last_name = :l AND first_name = :f");
        $st->execute([":l" => $last, ":f" => $first]);
        return (int) $st->fetchColumn() > 0;
    }

    public function create(string $last, string $first, string $grade, string $section, string $contact): int
    {
        $st = $this->pdo->prepare("INSERT INTO patient (last_name, first_name, grade_level, section, parent_contact)
                                   VALUES (:l, :f, :g, :s, :c)");
        $st->execute([
            ":l" => $last,
            ":f" => $first,
            ":g" => $grade,
            ":s" => $section,
            ":c" => $contact
        ]);
        return (int) $this->pdo->lastInsertId();
    }

    public function findByLastName(string $q): array
    {
        $st = $this->pdo->prepare("SELECT PatientID FROM patient WHERE last_name LIKE :q");
        $st->execute([":q" => "%" . $q . "%"]);
        return array_map("intval", $st->fetchAll(PDO::FETCH_COLUMN));
    }

    // One row per clinic visit, newest first, with a "medicines" text and "handled_by".
    public function getVisits(array $patientIds): array
    {
        if(!$patientIds){ return []; }
        $marks = implode(",", array_fill(0, count($patientIds), "?"));
        $st = $this->pdo->prepare("SELECT a.AdmissionID, a.admitted_at, a.sickness, a.status,
                       p.last_name, p.first_name,
                       COALESCE(CONCAT(r.last_name, ', ', r.first_name), CONCAT(e.last_name, ', ', e.first_name)) AS handled_by
                FROM admission a
                JOIN patient p ON p.PatientID = a.PatientID
                LEFT JOIN employee e ON e.EmployeeID = a.EmployeeID
                LEFT JOIN employee r ON r.EmployeeID = a.reviewed_by
                WHERE a.PatientID IN ($marks)
                ORDER BY a.admitted_at DESC");
        $st->execute($patientIds);
        $visits = $st->fetchAll(PDO::FETCH_ASSOC);

        $rx = $this->pdo->prepare("SELECT m.medicine_name, pr.quantity_given
                                   FROM prescription pr JOIN medicine m ON m.Medicine_ID = pr.MedicineID
                                   WHERE pr.AdmissionID = :a ORDER BY pr.PrescriptionID");
        foreach($visits as &$v){
            $rx->execute([":a" => $v["AdmissionID"]]);
            $parts = [];
            foreach($rx->fetchAll(PDO::FETCH_ASSOC) as $m){
                $parts[] = $m["medicine_name"] . " (x" . (int) $m["quantity_given"] . ")";
            }
            $v["medicines"] = $parts ? implode(", ", $parts)
                                     : (in_array($v["status"], ["open", "under_review"], true) ? "None yet" : "None");
        }
        unset($v);
        return $visits;
    }
}