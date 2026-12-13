
<?php

function redirect(string $url): never
{
    header("Location: " . $url);
    exit;
}

function isLoggedIn(): bool
{
    return isset($_SESSION['user']);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}
