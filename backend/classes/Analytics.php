<?php
ini_set("display_errors", "1");
error_reporting(E_ALL);
class Analytics
{
    const FEVER        = 38.0;  // °C and above counts as fever
    const WAIT_DAYS    = 2;     // open this many days or more = waiting too long
    const OUTBREAK_MIN = 5;     // same sickness this many times...
    const OUTBREAK_DAYS = 7;    // ...within this many days

    private PDO $pdo;
    public function __construct(PDO $pdo){ $this->pdo = $pdo; }

    private const RANGE = "a.admitted_at >= :f AND a.admitted_at < DATE_ADD(:t, INTERVAL 1 DAY)";

    public function summary(string $from, string $to): array
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) AS total, AVG(a.temperature) AS avg_t,
                                          MAX(a.temperature) AS max_t, MIN(a.temperature) AS min_t
                                   FROM admission a WHERE " . self::RANGE);
        $st->execute([":f" => $from, ":t" => $to]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    public function topSicknesses(string $from, string $to, int $limit = 5): array
    {
        $st = $this->pdo->prepare("SELECT a.sickness, COUNT(*) AS n FROM admission a WHERE " . self::RANGE . "
                                   GROUP BY a.sickness ORDER BY n DESC, a.sickness ASC LIMIT " . (int) $limit);
        $st->execute([":f" => $from, ":t" => $to]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function medicinesUsed(string $from, string $to): array
    {
        $st = $this->pdo->prepare("SELECT m.medicine_name, SUM(pr.quantity_given) AS qty
                                   FROM prescription pr
                                   JOIN admission a ON a.AdmissionID = pr.AdmissionID
                                   JOIN medicine m ON m.Medicine_ID = pr.MedicineID
                                   WHERE " . self::RANGE . "
                                   GROUP BY m.Medicine_ID, m.medicine_name ORDER BY qty DESC");
        $st->execute([":f" => $from, ":t" => $to]);
        return $st->fetchAll(PDO::FETCH_ASSOC);
    }

    public function feverCases(string $from, string $to): array
    {
        $st = $this->pdo->prepare("SELECT COUNT(*) AS n, MAX(a.temperature) AS max_t FROM admission a
                                   WHERE a.temperature >= :fv AND " . self::RANGE);
        $st->execute([":fv" => self::FEVER, ":f" => $from, ":t" => $to]);
        return $st->fetch(PDO::FETCH_ASSOC);
    }

    // Admissions for the last $months months (oldest first), zeros filled in.
    public function perMonth(int $months = 5): array
    {
        $start = new DateTime("first day of this month 00:00:00");
        $start->modify("-" . ($months - 1) . " months");

        $st = $this->pdo->prepare("SELECT DATE_FORMAT(admitted_at, '%Y-%m') AS ym, COUNT(*) AS n
                                   FROM admission WHERE admitted_at >= :s GROUP BY ym");
        $st->execute([":s" => $start->format("Y-m-d")]);
        $found = $st->fetchAll(PDO::FETCH_KEY_PAIR);

        $out = [];
        for($i = 0; $i < $months; $i++){
            $key = $start->format("Y-m");
            $out[] = ["label" => $start->format("M"), "count" => (int) ($found[$key] ?? 0)];
            $start->modify("+1 month");
        }
        return $out;
    }

    // Stock left, average used per day (last 30 days) and days left.
    public function runway(): array
    {
        $rows = $this->pdo->query("SELECT m.medicine_name, m.stock_quantity,
                COALESCE(SUM(CASE WHEN a.admitted_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY) THEN pr.quantity_given END), 0) / 30 AS per_day
                FROM medicine m
                LEFT JOIN prescription pr ON pr.MedicineID = m.Medicine_ID
                LEFT JOIN admission a ON a.AdmissionID = pr.AdmissionID
                GROUP BY m.Medicine_ID, m.medicine_name, m.stock_quantity
                ORDER BY m.medicine_name")->fetchAll(PDO::FETCH_ASSOC);

        foreach($rows as &$r){
            $per = (float) $r["per_day"];
            $stock = (int) $r["stock_quantity"];
            $r["days_left"] = $per > 0 ? (int) floor($stock / $per) : null;
            $r["low"] = $stock < Medicine::LOW_STOCK || ($r["days_left"] !== null && $r["days_left"] <= 7);
        }
        unset($r);
        return $rows;
    }

    // Live alerts for the Analytics page. Each: ["kind" => ..., "label" => ..., "text" => ...]
    public function alerts(): array
    {
        $out = [];

        foreach((new Medicine($this->pdo))->getLow() as $m){
            $n = (int) $m["stock_quantity"];
            $out[] = ["kind" => "low", "label" => "Low stock",
                      "text" => $m["medicine_name"] . ($n === 0 ? " is out of stock." : " has only " . $n . " left.")];
        }

        $st = $this->pdo->prepare("SELECT p.last_name, p.first_name, a.temperature FROM admission a
                                   JOIN patient p ON p.PatientID = a.PatientID
                                   WHERE DATE(a.admitted_at) = CURDATE() AND a.temperature >= :fv
                                   ORDER BY a.temperature DESC");
        $st->execute([":fv" => self::FEVER]);
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $f){
            $out[] = ["kind" => "fever", "label" => "Fever",
                      "text" => $f["last_name"] . ", " . $f["first_name"] . " has a temperature of " . $f["temperature"] . " °C today."];
        }

        $st = $this->pdo->prepare("SELECT COUNT(*) FROM admission
                                   WHERE status = 'open' AND DATEDIFF(CURDATE(), DATE(admitted_at)) >= :d");
        $st->execute([":d" => self::WAIT_DAYS]);
        $n = (int) $st->fetchColumn();
        if($n > 0){
            $out[] = ["kind" => "wait", "label" => "Waiting too long",
                      "text" => $n . ($n === 1 ? " case has" : " cases have") . " been open for " . self::WAIT_DAYS . " days or more."];
        }

        $st = $this->pdo->prepare("SELECT sickness, COUNT(*) AS n FROM admission
                                   WHERE admitted_at >= DATE_SUB(CURDATE(), INTERVAL :d DAY)
                                   GROUP BY sickness HAVING n >= :min ORDER BY n DESC");
        $st->bindValue(":d", self::OUTBREAK_DAYS - 1, PDO::PARAM_INT);
        $st->bindValue(":min", self::OUTBREAK_MIN, PDO::PARAM_INT);
        $st->execute();
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $o){
            $out[] = ["kind" => "outbreak", "label" => "Possible outbreak",
                      "text" => $o["sickness"] . " was recorded " . (int) $o["n"] . " times in the last " . self::OUTBREAK_DAYS . " days."];
        }
        return $out;
    }

    // Sicknesses that hit OUTBREAK_MIN within any OUTBREAK_DAYS window in the range.
    public function outbreaksIn(string $from, string $to): array
    {
        $st = $this->pdo->prepare("SELECT a.sickness, DATE(a.admitted_at) AS d FROM admission a
                                   WHERE " . self::RANGE . " ORDER BY a.sickness, a.admitted_at");
        $st->execute([":f" => $from, ":t" => $to]);
        $by = [];
        foreach($st->fetchAll(PDO::FETCH_ASSOC) as $r){
            $by[mb_strtolower($r["sickness"])]["name"] = $r["sickness"];
            $by[mb_strtolower($r["sickness"])]["dates"][] = strtotime($r["d"]);
        }
        $out = [];
        foreach($by as $info){
            $best = 0;
            $dates = $info["dates"];
            foreach($dates as $start){
                $cnt = 0;
                foreach($dates as $d){
                    if($d >= $start && $d < $start + self::OUTBREAK_DAYS * 86400){ $cnt++; }
                }
                $best = max($best, $cnt);
            }
            if($best >= self::OUTBREAK_MIN){ $out[] = ["name" => $info["name"], "count" => $best]; }
        }
        return $out;
    }
}