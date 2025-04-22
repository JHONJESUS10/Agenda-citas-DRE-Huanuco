<?php
session_start();  // Debe ser la primera línea, sin espacios antes

$servername = "localhost";
$usernameDB = "root";
$passwordDB = "";
$dbname = "agenda_citas";

// Conexión a la base de datos
$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Obtener datos del formulario
$username = $_POST['username'] ?? '';
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    header("Location: login.html?error=campos_vacios");
    exit;
}

// Consulta preparada para buscar el usuario
$stmt = $conn->prepare("SELECT * FROM usuarios WHERE username = ?");
$stmt->bind_param("s", $username);
$stmt->execute();
$result = $stmt->get_result();

if ($result->num_rows === 1) {
    $user = $result->fetch_assoc();

    // Verifica la contraseña (en este ejemplo, en texto plano)
    if (password_verify($password, $user['password'])) {

        // Guardar la oficina en la sesión
        $_SESSION['oficina'] = $user['oficina'];
        header("Location: panel_oficina.html");
        exit;
    } else {
        header("Location: login.html?error=contraseña_incorrecta");
        exit;
    }
} else {
    header("Location: login.html?error=usuario_no_encontrado");
    exit;
}

$stmt->close();
$conn->close();
?>
