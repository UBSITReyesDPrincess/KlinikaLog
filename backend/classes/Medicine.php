<?php
class Medicine
{
    const MAX_STOCK = 32767;   // stock_quantity is smallint
    const LOW_STOCK = 10;      // "low" means LESS than this many left

    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    public function countLowStock(): int
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM medicine WHERE stock_quantity < :low");
        $st->execute([":low" => self::LOW_STOCK]);
        return (int) $st->fetchColumn();
    }

    public function getAll(): array
    {
        return $this->pdo->query("SELECT Medicine_ID, medicine_name, COALESCE(description, '') AS description, stock_quantity
                                  FROM medicine ORDER BY medicine_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getLow(): array
    {
        $st = $this->pdo->prepare("SELECT medicine_name, stock_quantity FROM medicine
                                   WHERE stock_quantity < :low ORDER BY stock_quantity ASC, medicine_name");
        $st->execute([":low" => self::LOW_STOCK]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getInStock(): array
    {
        return $this->pdo->query("SELECT Medicine_ID, medicine_name, stock_quantity
                                  FROM medicine WHERE stock_quantity > 0
                                  ORDER BY medicine_name ASC")->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getById(int $id)
    {
        $st = $this->pdo->prepare("SELECT * FROM medicine WHERE Medicine_ID = :id");
        $st->execute([":id" => $id]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    public function nameExists(string $name): bool
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) FROM medicine WHERE medicine_name = :n");
        $st->execute([":n" => $name]);
        return (int) $st->fetchColumn() > 0;
    }

    public function create(string $name, string $description, int $stock): int
    {
        $st = $this->pdo->prepare("INSERT INTO medicine (medicine_name, description, stock_quantity) VALUES (:n, :d, :s)");
        $st->execute([":n" => $name, ":d" => $description, ":s" => $stock]);
        return (int) $this->pdo->lastInsertId();
    }

    // Returns false if the new total would pass MAX_STOCK.
    public function addStock(int $id, int $qty): bool
    {
        $st = $this->pdo->prepare("UPDATE medicine SET stock_quantity = stock_quantity + :q
                                   WHERE Medicine_ID = :id AND stock_quantity + :q2 <= :max");
        $st->execute([":q" => $qty, ":q2" => $qty, ":id" => $id, ":max" => self::MAX_STOCK]);
        return $st->rowCount() > 0;
    }
}