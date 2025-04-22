<?php
// convert_passwords.php
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "agenda_citas";

$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Conexión fallida: " . $conn->connect_error);
}

$sql = "SELECT id, password FROM usuarios";
$result = $conn->query($sql);

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $id = $row["id"];
        $pass = $row["password"];
        
        // Si la contraseña no comienza con $2y$, asumimos que está en texto plano
        if (strpos($pass, '$2y$') !== 0) {
            $hashed = password_hash($pass, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("UPDATE usuarios SET password = ? WHERE id = ?");
            $stmt->bind_param("si", $hashed, $id);
            if ($stmt->execute()) {
                echo "Usuario $id: contraseña actualizada correctamente.<br>";
            } else {
                echo "Usuario $id: error al actualizar.<br>";
            }
            $stmt->close();
        } else {
            echo "Usuario $id: la contraseña ya está hasheada.<br>";
        }
    }
} else {
    echo "No se encontraron usuarios.";
}

$conn->close();
?>
