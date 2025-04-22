<?php
session_start();
require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

// Verificar que el usuario esté autenticado
if (!isset($_SESSION['oficina'])) {
    die("No tienes acceso a esta sección.");
}

// Parámetros de conexión
$servername = "localhost";
$username = "root";
$password = "";
$dbname = "agenda_citas";

// Conexión a la base de datos
$conn = new mysqli($servername, $username, $password, $dbname);
if ($conn->connect_error) {
    die("Error de conexión: " . $conn->connect_error);
}

// Recuperar la oficina de la sesión
$oficina = $_SESSION['oficina'];

// Recuperar filtros (GET)
$dni = $_GET['dni'] ?? '';
$fecha = $_GET['fecha'] ?? '';
$estado = $_GET['estado'] ?? '';

// Construir la cláusula WHERE
$where = "WHERE oficina = ?";
$params = [$oficina];
$types = "s";

if ($dni !== '') {
    $where .= " AND dni = ?";
    $params[] = $dni;
    $types .= "s";
}
if ($fecha !== '') {
    $where .= " AND fecha = ?";
    $params[] = $fecha;
    $types .= "s";
}
if ($estado !== '') {
    $where .= " AND estado = ?";
    $params[] = $estado;
    $types .= "s";
} else {
    // Solo pendientes si no se selecciona estado
    $where .= " AND (estado IS NULL OR estado = '' OR estado = 'Pendiente')";
}

$sql = "SELECT id, dni, nombre, fecha, hora, asunto, estado
        FROM citas
        $where
        ORDER BY fecha ASC, hora ASC";

$stmt = $conn->prepare($sql);
$stmt->bind_param($types, ...$params);
$stmt->execute();
$result = $stmt->get_result();

// Crear el archivo Excel
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

// 1. Título de la Oficina en la celda A1
$sheet->setCellValue('A1', "Reporte de la Oficina: $oficina");
$sheet->mergeCells('A1:G1');

// Aplicar estilo al título (A1)
$sheet->getStyle('A1')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 14,
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
    ],
]);
$sheet->getRowDimension(1)->setRowHeight(25);

// 2. Encabezados en la fila 3
$sheet->setCellValue('A3', 'ID');
$sheet->setCellValue('B3', 'DNI');
$sheet->setCellValue('C3', 'Nombre');
$sheet->setCellValue('D3', 'Fecha');
$sheet->setCellValue('E3', 'Hora');
$sheet->setCellValue('F3', 'Asunto');
$sheet->setCellValue('G3', 'Estado');

// Aplicar estilo a los encabezados (fila 3)
$sheet->getStyle('A3:G3')->applyFromArray([
    'font' => [
        'bold' => true,
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical'   => Alignment::VERTICAL_CENTER,
    ],
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
        ],
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => [
            // Color azul (puedes cambiarlo)
            'argb' => 'FF4E8EF7',
        ],
    ],
]);

// 3. Insertar datos desde la fila 4
$rowNumber = 4;
while ($rowData = $result->fetch_assoc()) {
    $sheet->setCellValue('A' . $rowNumber, $rowData['id']);
    $sheet->setCellValue('B' . $rowNumber, $rowData['dni']);
    $sheet->setCellValue('C' . $rowNumber, $rowData['nombre']);
    $sheet->setCellValue('D' . $rowNumber, $rowData['fecha']);
    $sheet->setCellValue('E' . $rowNumber, $rowData['hora']);
    $sheet->setCellValue('F' . $rowNumber, $rowData['asunto']);
    $sheet->setCellValue('G' . $rowNumber, $rowData['estado']);
    $rowNumber++;
}

// Cerrar statement y conexión
$stmt->close();
$conn->close();

// Aplicar bordes y formato a todo el rango de datos (A3 hasta G en la última fila)
$highestRow = $rowNumber - 1;
$sheet->getStyle("A3:G{$highestRow}")->applyFromArray([
    'borders' => [
        'allBorders' => [
            'borderStyle' => Border::BORDER_THIN,
            'color' => ['argb' => 'FF000000'],
        ],
    ],
    'alignment' => [
        'vertical'   => Alignment::VERTICAL_CENTER,
    ],
]);

// Ajustar anchos de columnas
foreach (range('A', 'G') as $columnID) {
    $sheet->getColumnDimension($columnID)->setAutoSize(true);
}

// Descargar el archivo
header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="reporte_citas.xlsx"');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');
exit;
