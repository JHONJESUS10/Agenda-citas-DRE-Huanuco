<?php
header('Content-Type: application/json');
session_start();

$servername = "localhost";
$usernameDB = "root";
$passwordDB = "";
$dbname = "agenda_citas";

try {
    $conn = new mysqli($servername, $usernameDB, $passwordDB, $dbname);
    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }

    $id = $_POST['id'] ?? '';
    $estado = $_POST['estado'] ?? '';

    if (empty($id) || empty($estado)) {
        throw new Exception("Datos incompletos.");
    }

    // Preparar la consulta
    // Asegúrate de que tu tabla 'citas' tenga un campo 'estado' para guardar "Atendido" o "No se presentó".
    $stmt = $conn->prepare("UPDATE citas SET estado = ? WHERE id = ?");
    if (!$stmt) {
        throw new Exception("Error en la preparación de la consulta: " . $conn->error);
    }

    $stmt->bind_param("si", $estado, $id);
    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Estado actualizado correctamente."
        ]);
    } else {
        throw new Exception("Error al actualizar el estado: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
