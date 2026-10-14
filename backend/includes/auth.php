<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function require_role(array $roles, $loginPath = "../../login.php")
{
    if (
        !isset($_SESSION["ROLE"]) ||
        !in_array($_SESSION["ROLE"], $roles, true)
    ) {
        header("Location: " . $loginPath);
        exit;
    }
}

function role_label($role)
{
    $labels = [
        "admin" => "Administrator",
        "medical" => "Medical Personnel",
        "non-medical" => "Non-Medical Personnel"
    ];

    return $labels[$role] ?? $role;
}
?>