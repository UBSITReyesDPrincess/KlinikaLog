<?php
if(session_status() === PHP_SESSION_NONE){ session_start(); }
date_default_timezone_set("Asia/Manila");

function h($v): string { return htmlspecialchars((string) $v, ENT_QUOTES, "UTF-8"); }
function fmt_dt($dt): string { return $dt ? date("Y-m-d H:i", strtotime($dt)) : ""; }
function fmt_date($dt): string { return $dt ? date("Y-m-d", strtotime($dt)) : ""; }
function text_length(string $s): int { return mb_strlen($s, "UTF-8"); }
function redirect(string $url): void { header("Location: " . $url); exit; }

function valid_date(string $d): bool {
    $x = DateTime::createFromFormat("Y-m-d", $d);
    return $x && $x->format("Y-m-d") === $d;
}

function flash(string $msg, string $type = "ok"): void {
    $_SESSION["flash"] = ["msg" => $msg, "type" => $type];
}

function flash_render(): string {
    if(empty($_SESSION["flash"])){ return ""; }
    $f = $_SESSION["flash"];
    unset($_SESSION["flash"]);
    $cls = $f["type"] === "err" ? "flash err" : "flash ok";
    return '<div class="' . $cls . '">' . h($f["msg"]) . '</div>';
}

function status_label(string $s): string {
    $map = ["open" => "Open", "under_review" => "Under Review",
            "referred" => "Referred", "resolved" => "Resolved"];
    return $map[$s] ?? ucfirst(str_replace("_", " ", $s));
}

function status_badge(string $s): string {
    return '<span class="badge s-' . h($s) . '">' . h(status_label($s)) . '</span>';
}

function days_label($n): string {
    $n = (int) $n;
    if($n <= 0){ return "Today"; }
    return $n . ($n === 1 ? " day" : " days");
}

// "Reyes, Princess (Non-Medical)" for reports recorded by non-medical staff.
function recorded_label(array $row): string {
    $name = (string) ($row["recorded_by"] ?? "");
    return ($row["recorded_role"] ?? "") === "non-medical" ? $name . " (Non-Medical)" : $name;
}

function csrf_field(): string {
    if(empty($_SESSION["csrf"])){ $_SESSION["csrf"] = bin2hex(random_bytes(32)); }
    return '<input type="hidden" name="csrf" value="' . h($_SESSION["csrf"]) . '">';
}

function csrf_verify(): void {
    $ok = isset($_POST["csrf"], $_SESSION["csrf"]) && hash_equals($_SESSION["csrf"], (string) $_POST["csrf"]);
    if(!$ok){ http_response_code(400); exit("Invalid form token. Go back and try again."); }
}