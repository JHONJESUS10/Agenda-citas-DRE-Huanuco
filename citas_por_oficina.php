<?php
session_start();
header('Content-Type: application/json');

// Verificar si la oficina está en sesión
if (!isset($_SESSION['oficina'])) {
    echo json_encode([
        "success" => false,
        "message" => "No tienes acceso a esta sección. Inicia sesión primero."
    ]);
    exit;
}

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "agenda_citas";

$oficina = $_SESSION['oficina'];
$dni = $_GET['dni'] ?? '';
$fecha = $_GET['fecha'] ?? '';
$estado = $_GET['estado'] ?? '';

// Construir la cláusula WHERE
$where = "WHERE oficina = ?";
$params = [$oficina];
$types = "s";

// Filtro por DNI
if ($dni !== '') {
    $where .= " AND dni = ?";
    $params[] = $dni;
    $types .= "s";
}

// Filtro por fecha
if ($fecha !== '') {
    $where .= " AND fecha = ?";
    $params[] = $fecha;
    $types .= "s";
}

// Filtro por estado
if ($estado !== '') {
    $where .= " AND estado = ?";
    $params[] = $estado;
    $types .= "s";
} else {
    // Si no se ingresó DNI ni fecha, mostrar solo pendientes
    if ($dni === '' && $fecha === '') {
        $where .= " AND (estado IS NULL OR estado = '' OR estado = 'Pendiente')";
    }
    // Si se ingresó DNI o fecha, no se aplica filtro por estado (se muestran todos)
}

$sql = "SELECT id, dni, nombre, fecha, hora, asunto, estado
        FROM citas
        $where
        ORDER BY fecha ASC, hora ASC";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    echo json_encode([
        "success" => false,
        "message" => "Error de conexión: " . $conn->connect_error
    ]);
    exit;
}

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

$citas = [];
while ($row = $result->fetch_assoc()) {
    $citas[] = $row;
}

echo json_encode([
    "success" => true,
    "data" => $citas
]);

$stmt->close();
$conn->close();
