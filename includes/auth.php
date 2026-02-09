<?php
session_start();

function estaLogado() {
    return isset($_SESSION['usuario_id']);
}

function redirecionarSeNaoLogado() {
    if (!estaLogado()) {
        header("Location: login.php");
        exit();
    }
}

function eAdmin() {
    return isset($_SESSION['usuario_nivel']) && $_SESSION['usuario_nivel'] === 'adm';
}

function logout() {
    session_destroy();
    header("Location: login.php");
    exit();
}
?>
