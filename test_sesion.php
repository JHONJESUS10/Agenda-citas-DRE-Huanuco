<?php
session_start();

if (!isset($_SESSION['prueba'])) {
    $_SESSION['prueba'] = "Sesión funcionando correctamente.";
} 

echo $_SESSION['prueba'];
