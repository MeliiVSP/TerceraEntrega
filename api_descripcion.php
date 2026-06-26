<?php
header('Content-Type: application/json');

$nombre    = $_GET['nombre']    ?? '';
$genero    = $_GET['genero']    ?? '';
$plataforma = $_GET['plataforma'] ?? '';
$anio      = $_GET['anio']      ?? '';
$publisher = $_GET['publisher'] ?? '';
$ventas    = $_GET['ventas']    ?? '';

$descripciones = [
    'Action'      => "Un juego de acción lleno de adrenalina donde los reflejos y la velocidad son clave.",
    'Sports'      => "Un título deportivo que captura la emoción y competencia del deporte real.",
    'Racing'      => "Una experiencia de carreras que pone a prueba tus habilidades al volante.",
    'Role-Playing' => "Un RPG épico con una historia profunda y personajes memorables.",
    'Shooter'     => "Un shooter intenso que te mantiene alerta en cada momento.",
    'Platform'    => "Un juego de plataformas clásico con niveles creativos y desafiantes.",
    'Misc'        => "Un título único que mezcla diferentes mecánicas de juego.",
    'Fighting'    => "Un juego de peleas con combates dinámicos y personajes únicos.",
    'Simulation'  => "Una simulación detallada que recrea experiencias del mundo real.",
    'Puzzle'      => "Un juego de puzzles que desafía tu ingenio y lógica.",
    'Adventure'   => "Una aventura llena de exploración, misterios y decisiones importantes.",
    'Strategy'    => "Un juego de estrategia que requiere planificación y pensamiento táctico.",
];

$desc_base = $descripciones[$genero] ?? "Un videojuego destacado de la industria del gaming.";

$descripcion = "$nombre es un juego de $genero desarrollado por $publisher, lanzado en $anio para $plataforma. "
             . $desc_base
             . " Con $ventas millones de copias vendidas a nivel mundial, se consolidó como uno de los títulos más importantes de su época.";

echo json_encode(['descripcion' => $descripcion]);
?>