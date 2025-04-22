<?php
session_start();
header('Content-Type: application/json');

if (!isset($_SESSION['oficina'])) {
    echo json_encode(['success' => false, 'message' => 'No autenticado.']);
    exit;
}

$adminId = $_SESSION['oficina'];
$currentPassword = trim($_POST['currentPassword'] ?? '');
$newPassword = trim($_POST['newPassword'] ?? '');
$confirmPassword = trim($_POST['confirmPassword'] ?? '');

// Validación
if (empty($currentPassword) || empty($newPassword) || empty($confirmPassword)) {
    echo json_encode(['success' => false, 'message' => 'Complete todos los campos.']);
    exit;
}

if ($newPassword !== $confirmPassword) {
    echo json_encode(['success' => false, 'message' => 'Las nuevas contraseñas no coinciden.']);
    exit;
}

$servername = "localhost";
$usernameDB = "root";
$passwordDB = "";
$dbname = "agenda_citas";

$conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
if ($conn->connect_error) {
    echo json_encode(['success' => false, 'message' => 'Error de conexión.']);
    exit;
}

// Buscar la contraseña actual
$stmt = $conn->prepare("SELECT password FROM usuarios WHERE oficina = ?");
$stmt->bind_param("s", $adminId);
$stmt->execute();
$stmt->bind_result($hashedPassword);
$stmt->fetch();
$stmt->close();

if (!password_verify($currentPassword, $hashedPassword)) {
    echo json_encode(['success' => false, 'message' => 'La contraseña actual es incorrecta.']);
    exit;
}

// Actualizar la nueva contraseña
$newHashed = password_hash($newPassword, PASSWORD_DEFAULT);
$stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE oficina = ?");
$stmt->bind_param("ss", $newHashed, $adminId);
if ($stmt->execute()) {
    echo json_encode(['success' => true, 'message' => 'Contraseña actualizada correctamente.']);
} else {
    echo json_encode(['success' => false, 'message' => 'Error al actualizar la contraseña.']);
}
$stmt->close();
$conn->close();
?>
