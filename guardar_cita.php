<?php
date_default_timezone_set('America/Lima');
header('Content-Type: application/json');

$servername = "localhost";
$username = "root";
$password = "";
$dbname = "agenda_citas";

try {
    // Conexión a la base de datos
    $conn = new mysqli($servername, $username, $password, $dbname);

    if ($conn->connect_error) {
        throw new Exception("Error de conexión: " . $conn->connect_error);
    }

    // Obtener datos del formulario
    $dni = $_POST['dni'] ?? '';
    $nombre = $_POST['nombre'] ?? '';
    $email = $_POST['email'] ?? '';
    $telefono = $_POST['telefono'] ?? '';
    $fecha = $_POST['fecha'] ?? '';
    $hora = $_POST['hora'] ?? '';
    $oficina = $_POST['oficina'] ?? '';
    $asunto = $_POST['asunto'] ?? '';  // <-- Nuevo campo

    // Validar campos vacíos (solo para los obligatorios)
    if (empty($dni) || empty($nombre) || empty($email) || empty($fecha) || empty($hora) || empty($oficina)) {
        throw new Exception("Todos los campos obligatorios deben estar completos.");
    }

    // Validar DNI (8 dígitos)
    if (!preg_match('/^\d{8}$/', $dni)) {
        throw new Exception("El DNI debe tener 8 dígitos.");
    }

    // Validar correo electrónico
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        throw new Exception("El correo electrónico no es válido.");
    }

    // Validar que la fecha no sea hoy ni una fecha pasada
    $fechaSeleccionada = new DateTime($fecha);
    $fechaActual = new DateTime();
    if ($fechaSeleccionada->format('Y-m-d') <= $fechaActual->format('Y-m-d')) {
        throw new Exception("No se pueden agendar citas para el mismo día o fechas pasadas.");
    }

    // Consulta preparada (incluyendo el campo asunto)
    $stmt = $conn->prepare("INSERT INTO citas (dni, nombre, email, telefono, fecha, hora, oficina, asunto) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    if (!$stmt) {
        throw new Exception("Error en la preparación de la consulta: " . $conn->error);
    }

    $stmt->bind_param("ssssssss", $dni, $nombre, $email, $telefono, $fecha, $hora, $oficina, $asunto);

    if ($stmt->execute()) {
        echo json_encode([
            "success" => true,
            "message" => "Cita guardada exitosamente."
        ]);
    } else {
        throw new Exception("Error al guardar: " . $stmt->error);
    }

    $stmt->close();
    $conn->close();
} catch (Exception $e) {
    echo json_encode([
        "success" => false,
        "message" => $e->getMessage()
    ]);
}
?>
