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

    // Obtener DNI del formulario
    $dni = $_POST['dni'] ?? '';

    // Validar DNI (8 dígitos)
    if (!preg_match('/^\d{8}$/', $dni)) {
        throw new Exception("El DNI debe tener 8 dígitos.");
    }

    // Consulta preparada
    $stmt = $conn->prepare("SELECT * FROM citas WHERE dni = ?");
    if (!$stmt) {
        throw new Exception("Error en la preparación de la consulta: " . $conn->error);
    }

    $stmt->bind_param("s", $dni);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows > 0) {
        $cita = $result->fetch_assoc();
        // Formatear la fecha antes de devolverla
        $fechaFormateada = date("m/d/Y", strtotime($cita['fecha']));
        $cita['fecha'] = $fechaFormateada;

        echo json_encode([
            "success" => true,
            "data" => $cita
        ]);
    } else {
        echo json_encode([
            "success" => false,
            "message" => "No se encontraron citas para el DNI proporcionado." 
        ]);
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