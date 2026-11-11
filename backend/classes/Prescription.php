<?php
class Prescription
{
    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    // Gives medicine and lowers stock in one transaction. Returns the medicine name.
    public function create(int $admissionId, int $medicineId, int $qty, string $dosage): string
    {
        $this->pdo->beginTransaction();
        try{
            $st = $this->pdo->prepare("SELECT medicine_name, stock_quantity FROM medicine WHERE Medicine_ID = :id FOR UPDATE");
            $st->execute([":id" => $medicineId]);
            $med = $st->fetch(PDO::FETCH_ASSOC);

            if(!$med){ throw new RuntimeException("That medicine was not found."); }
            if((int) $med["stock_quantity"] < $qty){
                throw new RuntimeException("Only " . (int) $med["stock_quantity"] . " in stock. Lower the quantity.");
            }

            $this->pdo->prepare("UPDATE medicine SET stock_quantity = stock_quantity - :q WHERE Medicine_ID = :id")
                      ->execute([":q" => $qty, ":id" => $medicineId]);
            $this->pdo->prepare("INSERT INTO prescription (AdmissionID, MedicineID, quantity_given, dosageinstruction)
                                 VALUES (:a, :m, :q, :d)")
                      ->execute([":a" => $admissionId, ":m" => $medicineId, ":q" => $qty, ":d" => $dosage]);

            $this->pdo->commit();
            return $med["medicine_name"];
        }catch(Throwable $e){
            if($this->pdo->inTransaction()){ $this->pdo->rollBack(); }
            if($e instanceof RuntimeException){ throw $e; }
            throw new RuntimeException("Could not save the prescription.");
        }
    }

    public function getByAdmission(int $admissionId): array
    {
        $st = $this->pdo->prepare("SELECT pr.PrescriptionID, m.medicine_name, pr.quantity_given, pr.dosageinstruction
                                   FROM prescription pr JOIN medicine m ON m.Medicine_ID = pr.MedicineID
                                   WHERE pr.AdmissionID = :id ORDER BY pr.PrescriptionID ASC");
        $st->execute([":id" => $admissionId]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }
}