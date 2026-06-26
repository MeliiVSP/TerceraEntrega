<?php
header('Content-Type: application/json');
require_once 'config/conexion.php';

$id1 = intval($_GET['j1'] ?? 0);
$id2 = intval($_GET['j2'] ?? 0);

function getJuego($conn, $id) {
    $r = $conn->query("SELECT * FROM videojuegos WHERE id = $id")->fetch_assoc();
    return [
        'name' => $r['name'],
        'platform' => $r['platform'],
        'genre' => $r['genre'],
        'year' => $r['year'],
        'publisher' => $r['publisher'],
        'global_sales' => (float)$r['global_sales'],
        'na_sales' => (float)$r['na_sales'],
        'eu_sales' => (float)$r['eu_sales'],
        'jp_sales' => (float)$r['jp_sales'],
        'other_sales' => (float)$r['other_sales'],
    ];
}

echo json_encode([
    'j1' => getJuego($conn, $id1),
    'j2' => getJuego($conn, $id2),
]);
?>