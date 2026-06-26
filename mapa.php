<?php
require_once 'config/conexion.php';

// Ventas totales por región
$reg = $conn->query("SELECT SUM(na_sales) as na, SUM(eu_sales) as eu, SUM(jp_sales) as jp, SUM(other_sales) as other FROM videojuegos")->fetch_assoc();
$total = $reg['na'] + $reg['eu'] + $reg['jp'] + $reg['other'];

// Evolución por año para cada región
function evolucion_region($conn, $campo) {
    $res = $conn->query("SELECT CAST(year AS SIGNED) as anio, SUM($campo) as total FROM videojuegos WHERE year IS NOT NULL AND year != 'N/A' AND CAST(year AS SIGNED) BETWEEN 1980 AND 2016 GROUP BY anio ORDER BY anio ASC");
    $años = []; $ventas = [];
    while($r = $res->fetch_assoc()) { $años[] = (int)$r['anio']; $ventas[] = round($r['total'],2); }
    return ['años' => $años, 'ventas' => $ventas];
}

// Publisher dominante por región
function publisher_top($conn, $campo) {
    return $conn->query("SELECT publisher, SUM($campo) as total FROM videojuegos WHERE publisher != '' GROUP BY publisher ORDER BY total DESC LIMIT 1")->fetch_assoc()['publisher'];
}

// Género dominante por región
function genero_top($conn, $campo) {
    return $conn->query("SELECT genre, SUM($campo) as total FROM videojuegos WHERE genre != '' GROUP BY genre ORDER BY total DESC LIMIT 1")->fetch_assoc()['genre'];
}

// Año pico por región
function año_pico($conn, $campo) {
    return $conn->query("SELECT CAST(year AS SIGNED) as anio, SUM($campo) as total FROM videojuegos WHERE year IS NOT NULL AND year != 'N/A' AND CAST(year AS SIGNED) BETWEEN 1980 AND 2016 GROUP BY anio ORDER BY total DESC LIMIT 1")->fetch_assoc();
}

// Género global dominante
$gen_global = genero_top($conn, 'global_sales');

// Datos por región
$datos = [
    'na' => [
        'nombre' => 'Norteamérica',
        'bandera' => '🇺🇸',
        'color' => '#FF6B6B',
        'ventas' => round($reg['na'], 2),
        'pct' => round($reg['na'] / $total * 100, 1),
        'publisher' => publisher_top($conn, 'na_sales'),
        'genero' => genero_top($conn, 'na_sales'),
        'pico' => año_pico($conn, 'na_sales'),
        'evolucion' => evolucion_region($conn, 'na_sales'),
        'dato_curioso' => '',
    ],
    'eu' => [
        'nombre' => 'Europa',
        'bandera' => '🇪🇺',
        'color' => '#4ECDC4',
        'ventas' => round($reg['eu'], 2),
        'pct' => round($reg['eu'] / $total * 100, 1),
        'publisher' => publisher_top($conn, 'eu_sales'),
        'genero' => genero_top($conn, 'eu_sales'),
        'pico' => año_pico($conn, 'eu_sales'),
        'evolucion' => evolucion_region($conn, 'eu_sales'),
        'dato_curioso' => '',
    ],
    'jp' => [
        'nombre' => 'Japón',
        'bandera' => '🇯🇵',
        'color' => '#45B7D1',
        'ventas' => round($reg['jp'], 2),
        'pct' => round($reg['jp'] / $total * 100, 1),
        'publisher' => publisher_top($conn, 'jp_sales'),
        'genero' => genero_top($conn, 'jp_sales'),
        'pico' => año_pico($conn, 'jp_sales'),
        'evolucion' => evolucion_region($conn, 'jp_sales'),
        'dato_curioso' => '',
    ],
    'other' => [
        'nombre' => 'Resto del mundo',
        'bandera' => '🌍',
        'color' => '#96CEB4',
        'ventas' => round($reg['other'], 2),
        'pct' => round($reg['other'] / $total * 100, 1),
        'publisher' => publisher_top($conn, 'other_sales'),
        'genero' => genero_top($conn, 'other_sales'),
        'pico' => año_pico($conn, 'other_sales'),
        'evolucion' => evolucion_region($conn, 'other_sales'),
        'dato_curioso' => '',
    ],
];

// Datos curiosos automáticos
$datos['na']['dato_curioso'] = "Norteamérica genera más ventas que Europa y Japón <strong>juntos</strong> ({$datos['na']['pct']}% del total global).";
$datos['eu']['dato_curioso'] = "Europa prefiere el género <strong>{$datos['eu']['genero']}</strong>" . ($datos['eu']['genero'] != $gen_global ? ", diferente al resto del mundo que prefiere <strong>$gen_global</strong>." : ", igual que el resto del mundo.");
$datos['jp']['dato_curioso'] = "Japón es la única región donde <strong>{$datos['jp']['genero']}</strong> domina sobre Action, reflejando su cultura única de gaming.";
$datos['other']['dato_curioso'] = "Esta región incluye Latinoamérica, Oceanía, Medio Oriente y África, con un pico histórico en <strong>{$datos['other']['pico']['anio']}</strong>.";
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex | Regiones</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        .mapa-wrapper {
            background: #1E1247;
            border-radius: 20px;
            padding: 24px;
            margin-bottom: 32px;
            border: 1px solid #6D3BFF22;
        }
        .mapa-hint {
            text-align: center;
            color: #8F6FFF;
            font-size: 0.85rem;
            margin-bottom: 16px;
            letter-spacing: 0.5px;
        }
        .mundo-svg { width: 100%; height: auto; }
        .region-path {
            cursor: pointer;
            transition: all 0.2s;
            stroke: #120826;
            stroke-width: 0.5;
        }
        .region-path:hover { filter: brightness(1.3); stroke: #fff; stroke-width: 1; }
        .region-path.activa { filter: brightness(1.4); stroke: #fff; stroke-width: 1.5; }

        .detalle-panel {
            display: none;
            background: #1E1247;
            border-radius: 20px;
            padding: 32px;
            margin-bottom: 32px;
            border: 1px solid #6D3BFF22;
            animation: slideIn 0.3s ease;
        }
        .detalle-panel.visible { display: block; }
        @keyframes slideIn { from { opacity:0; transform:translateY(12px); } to { opacity:1; transform:translateY(0); } }

        .detalle-header { display: flex; align-items: center; gap: 16px; margin-bottom: 24px; }
        .detalle-flag { font-size: 3rem; }
        .detalle-title { font-family: 'Poppins', sans-serif; font-size: 1.8rem; font-weight: 700; }
        .detalle-sub { color: #CFC4FF; font-size: 0.9rem; margin-top: 4px; }

        .dato-curioso {
            background: linear-gradient(135deg, #2a1660, #1a0d40);
            border-radius: 12px;
            padding: 16px 20px;
            border-left: 4px solid var(--color);
            color: #CFC4FF;
            font-size: 0.92rem;
            line-height: 1.65;
            margin-bottom: 24px;
        }
        .dato-curioso strong { color: #fff; }

        .kpi-row { display: grid; grid-template-columns: repeat(4, 1fr); gap: 16px; margin-bottom: 24px; }
        .kpi-mini { background: #120826; border-radius: 12px; padding: 16px; text-align: center; }
        .kpi-mini-num { font-family: 'Poppins', sans-serif; font-size: 1.2rem; font-weight: 700; display: block; }
        .kpi-mini-label { color: #CFC4FF; font-size: 0.75rem; margin-top: 4px; }

        .detalle-body { display: grid; grid-template-columns: 1.5fr 1fr; gap: 24px; }
        .chart-evolucion { position: relative; height: 260px; }

        .publisher-badge {
            display: inline-block;
            background: #2a1660;
            color: #CFC4FF;
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 0.82rem;
            margin-top: 8px;
        }

        .barra-region { margin-bottom: 10px; }
        .barra-label { display: flex; justify-content: space-between; margin-bottom: 4px; font-size: 0.82rem; color: #CFC4FF; }
        .barra-track { background: #120826; border-radius: 20px; height: 8px; }
        .barra-fill { height: 8px; border-radius: 20px; transition: width 0.6s ease; }

        .leyenda-mapa { display: flex; gap: 20px; justify-content: center; margin-top: 12px; flex-wrap: wrap; }
        .leyenda-item { display: flex; align-items: center; gap: 6px; font-size: 0.82rem; color: #CFC4FF; cursor: pointer; }
        .leyenda-dot { width: 12px; height: 12px; border-radius: 50%; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="img/logo.png" alt="GameDex" style="width:120px; border-radius:12px;">
    </div>
    <nav>
        <a href="index.php"> Inicio</a>
        <a href="juegos.php">Juegos</a>
        <a href="ranking.php">Rankings</a>
        <a href="tendencias.php">Tendencias</a>
        <a href="mapa.php" class="active"> Regiones</a>
        <a href="comparador.php">Comparador</a>
        <a href="acerca.php">Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title"> Mapa de Ventas</div>
    </header>

    <!-- MAPA MUNDIAL SVG -->
    <div class="mapa-wrapper">
        <p class="mapa-hint">✦ Haz clic en una región del mapa para explorar sus datos ✦</p>
        <svg class="mundo-svg" viewBox="0 0 1000 500" xmlns="http://www.w3.org/2000/svg">
    <defs>
        <filter id="glow">
            <feGaussianBlur stdDeviation="3" result="coloredBlur"/>
            <feMerge><feMergeNode in="coloredBlur"/><feMergeNode in="SourceGraphic"/></feMerge>
        </filter>
    </defs>

    <!-- Fondo con tu imagen -->
    <image href="img/mapa.jpg" x="0" y="0" width="1000" height="500" preserveAspectRatio="xMidYMid slice" opacity="0.6"/>
    <!-- Overlay oscuro para que los pines se vean bien -->
    <rect width="1000" height="500" fill="#0d0820" opacity="0.45"/>

    <!-- PIN NORTEAMÉRICA -->
    <g id="pin-na" onclick="seleccionar('na')" style="cursor:pointer;" filter="url(#glow)">
        <circle cx="200" cy="180" r="18" fill="#FF6B6B" opacity="0.9"/>
        <circle cx="200" cy="180" r="24" fill="#FF6B6B" opacity="0.25"/>
        <text x="200" y="185" text-anchor="middle" font-size="16" pointer-events="none">🇺🇸</text>
        <rect x="140" y="205" width="120" height="22" rx="11" fill="#FF6B6B" opacity="0.9"/>
        <text x="200" y="221" text-anchor="middle" fill="white" font-size="11" font-family="Inter" font-weight="600" pointer-events="none">Norteamérica</text>
    </g>

    <!-- PIN EUROPA -->
    <g id="pin-eu" onclick="seleccionar('eu')" style="cursor:pointer;" filter="url(#glow)">
        <circle cx="490" cy="150" r="18" fill="#4ECDC4" opacity="0.9"/>
        <circle cx="490" cy="150" r="24" fill="#4ECDC4" opacity="0.25"/>
        <text x="490" y="155" text-anchor="middle" font-size="16" pointer-events="none">🇪🇺</text>
        <rect x="455" y="175" width="72" height="22" rx="11" fill="#4ECDC4" opacity="0.9"/>
        <text x="491" y="191" text-anchor="middle" fill="white" font-size="11" font-family="Inter" font-weight="600" pointer-events="none">Europa</text>
    </g>

    <!-- PIN JAPÓN -->
    <g id="pin-jp" onclick="seleccionar('jp')" style="cursor:pointer;" filter="url(#glow)">
        <circle cx="790" cy="170" r="18" fill="#45B7D1" opacity="0.9"/>
        <circle cx="790" cy="170" r="24" fill="#45B7D1" opacity="0.25"/>
        <text x="790" y="175" text-anchor="middle" font-size="16" pointer-events="none">🇯🇵</text>
        <rect x="760" y="195" width="62" height="22" rx="11" fill="#45B7D1" opacity="0.9"/>
        <text x="791" y="211" text-anchor="middle" fill="white" font-size="11" font-family="Inter" font-weight="600" pointer-events="none">Japón</text>
    </g>

    <!-- PIN RESTO DEL MUNDO -->
    <g id="pin-other" onclick="seleccionar('other')" style="cursor:pointer;" filter="url(#glow)">
        <circle cx="600" cy="360" r="18" fill="#96CEB4" opacity="0.9"/>
        <circle cx="600" cy="360" r="24" fill="#96CEB4" opacity="0.25"/>
        <text x="600" y="365" text-anchor="middle" font-size="16" pointer-events="none">🌍</text>
        <rect x="545" y="385" width="112" height="22" rx="11" fill="#96CEB4" opacity="0.9"/>
        <text x="601" y="401" text-anchor="middle" fill="white" font-size="11" font-family="Inter" font-weight="600" pointer-events="none">Resto del mundo</text>
    </g>
</svg>

            <!-- NORTEAMÉRICA -->
            <path class="region-path" id="path-na" onclick="seleccionar('na')"
                fill="#FF6B6B"
                d="M80,60 L180,50 L240,55 L270,80 L260,110 L280,130 L275,160 L255,175 L240,200 L220,220 L200,240 L180,250 L160,240 L140,220 L120,200 L100,180 L85,160 L75,130 L70,100 Z"/>

            <!-- CENTROAMÉRICA / CARIBE (parte de other) -->
            <path class="region-path" id="path-other-ca" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M200,245 L220,240 L235,255 L230,275 L215,285 L200,275 L195,260 Z"/>

            <!-- SUDAMÉRICA (other) -->
            <path class="region-path" id="path-other-sa" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M175,285 L220,280 L245,290 L255,320 L250,360 L240,390 L220,410 L195,415 L175,400 L160,370 L155,340 L158,310 L165,290 Z"/>

            <!-- EUROPA -->
            <path class="region-path" id="path-eu" onclick="seleccionar('eu')"
                fill="#4ECDC4"
                d="M420,60 L480,55 L520,60 L540,80 L545,100 L530,120 L510,130 L490,135 L465,130 L445,115 L430,95 L420,75 Z"/>

            <!-- AFRICA (other) -->
            <path class="region-path" id="path-other-af" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M440,140 L500,135 L535,145 L545,170 L540,210 L525,245 L505,270 L480,280 L455,270 L440,245 L430,210 L428,175 L432,155 Z"/>

            <!-- RUSIA/ASIA CENTRAL (other) -->
            <path class="region-path" id="path-other-ru" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M550,55 L700,50 L760,65 L770,90 L740,110 L700,115 L650,110 L600,115 L560,105 L545,85 Z"/>

            <!-- MEDIO ORIENTE (other) -->
            <path class="region-path" id="path-other-me" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M545,120 L600,115 L620,130 L615,155 L595,165 L570,160 L548,145 Z"/>

            <!-- ASIA DEL SUR (other) -->
            <path class="region-path" id="path-other-as" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M625,130 L680,120 L710,135 L715,165 L700,185 L675,190 L650,180 L630,160 Z"/>

            <!-- JAPÓN -->
            <path class="region-path" id="path-jp" onclick="seleccionar('jp')"
                fill="#45B7D1"
                d="M780,100 L810,95 L825,110 L820,135 L805,145 L785,140 L775,125 L775,110 Z"/>

            <!-- CHINA/ASIA DEL ESTE (other) -->
            <path class="region-path" id="path-other-ch" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M710,105 L765,98 L775,115 L770,140 L750,155 L720,158 L700,145 L695,125 Z"/>

            <!-- OCEANÍA (other) -->
            <path class="region-path" id="path-other-oc" onclick="seleccionar('other')"
                fill="#96CEB4"
                d="M790,320 L840,310 L865,325 L860,355 L840,365 L810,360 L792,345 Z"/>

            <!-- ETIQUETAS -->
            <text x="155" y="155" text-anchor="middle" fill="white" font-size="11" font-family="Inter" font-weight="600" pointer-events="none">🇺🇸 NA</text>
            <text x="482" y="97" text-anchor="middle" fill="white" font-size="11" font-family="Inter" font-weight="600" pointer-events="none">🇪🇺 EU</text>
            <text x="798" y="122" text-anchor="middle" fill="white" font-size="10" font-family="Inter" font-weight="600" pointer-events="none">🇯🇵 JP</text>
            <text x="490" y="210" text-anchor="middle" fill="white" font-size="10" font-family="Inter" font-weight="600" pointer-events="none">🌍 Other</text>
        </svg>

        <!-- LEYENDA -->
        <div class="leyenda-mapa">
            <?php foreach($datos as $key => $d): ?>
            <div class="leyenda-item" onclick="seleccionar('<?php echo $key; ?>')">
                <div class="leyenda-dot" style="background:<?php echo $d['color']; ?>"></div>
                <span><?php echo $d['bandera']; ?> <?php echo $d['nombre']; ?> — <?php echo $d['pct']; ?>%</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- PANELES DE DETALLE -->
    <?php foreach($datos as $key => $d): ?>
    <div class="detalle-panel" id="panel-<?php echo $key; ?>" style="--color:<?php echo $d['color']; ?>">
        <div class="detalle-header">
            <span class="detalle-flag"><?php echo $d['bandera']; ?></span>
            <div>
                <div class="detalle-title"><?php echo $d['nombre']; ?></div>
                <div class="detalle-sub"><?php echo $d['pct']; ?>% de las ventas globales registradas</div>
            </div>
        </div>

        <div class="dato-curioso" style="--color:<?php echo $d['color']; ?>">
             <?php echo $d['dato_curioso']; ?>
        </div>

        <div class="kpi-row">
            <div class="kpi-mini">
                <span class="kpi-mini-num" style="color:<?php echo $d['color']; ?>"><?php echo number_format($d['ventas'],0); ?>M</span>
                <div class="kpi-mini-label">Ventas totales</div>
            </div>
            <div class="kpi-mini">
                <span class="kpi-mini-num" style="color:<?php echo $d['color']; ?>"><?php echo $d['pico']['anio']; ?></span>
                <div class="kpi-mini-label">Año pico</div>
            </div>
            <div class="kpi-mini">
                <span class="kpi-mini-num" style="color:<?php echo $d['color']; ?>; font-size:0.95rem;"><?php echo $d['genero']; ?></span>
                <div class="kpi-mini-label">Género favorito</div>
            </div>
            <div class="kpi-mini">
                <span class="kpi-mini-num" style="color:<?php echo $d['color']; ?>; font-size:0.85rem;"><?php echo $d['publisher']; ?></span>
                <div class="kpi-mini-label">Publisher líder</div>
            </div>
        </div>

        <div class="detalle-body">
            <div>
                <h3 style="font-size:0.95rem; color:#CFC4FF; margin-bottom:12px;">Evolución histórica de ventas</h3>
                <div class="chart-evolucion">
                    <canvas id="chart-<?php echo $key; ?>"></canvas>
                </div>
            </div>
            <div>
                <h3 style="font-size:0.95rem; color:#CFC4FF; margin-bottom:16px;">Participación global</h3>
                <?php foreach($datos as $k2 => $d2): ?>
                <div class="barra-region">
                    <div class="barra-label">
                        <span><?php echo $d2['bandera']; ?> <?php echo $d2['nombre']; ?></span>
                        <span style="color:<?php echo $d2['color']; ?>"><?php echo $d2['pct']; ?>%</span>
                    </div>
                    <div class="barra-track">
                        <div class="barra-fill" style="width:<?php echo $d2['pct']; ?>%; background:<?php echo $d2['color']; ?>;"></div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <footer class="footer">
        <p><strong>GameDex</strong> · MVSP & HATA · 250626 ·</p>
    </footer>
</main>

<script>
const colores = ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4','#FFEAA7','#DDA0DD'];
const chartsCreados = {};

const evolucionData = <?php echo json_encode([
    'na' => $datos['na']['evolucion'],
    'eu' => $datos['eu']['evolucion'],
    'jp' => $datos['jp']['evolucion'],
    'other' => $datos['other']['evolucion'],
]); ?>;

const regionColores = {
    'na': '#FF6B6B',
    'eu': '#4ECDC4',
    'jp': '#45B7D1',
    'other': '#96CEB4'
};

function seleccionar(key) {
    // Reset
    document.querySelectorAll('.detalle-panel').forEach(p => p.classList.remove('visible'));
    document.querySelectorAll('.region-path').forEach(p => p.classList.remove('activa'));

    // Activar
    document.getElementById('panel-' + key).classList.add('visible');

    // Activar paths del mapa
    document.querySelectorAll('[id^="path-' + key + '"], [id^="path-' + (key === 'other' ? 'other' : key) + '"]').forEach(p => {
        if(p.id.startsWith('path-' + key)) p.classList.add('activa');
    });

    // Scroll
    document.getElementById('panel-' + key).scrollIntoView({ behavior: 'smooth', block: 'start' });

    // Crear gráfica
    if(!chartsCreados[key]) {
        const ev = evolucionData[key];
        new Chart(document.getElementById('chart-' + key), {
            type: 'line',
            data: {
                labels: ev.años,
                datasets: [{
                    label: 'Ventas (M)',
                    data: ev.ventas,
                    borderColor: regionColores[key],
                    backgroundColor: regionColores[key] + '22',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    pointBackgroundColor: regionColores[key]
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    x: { ticks: { color: '#CFC4FF', font:{size:9} }, grid: { color: '#6D3BFF11' } },
                    y: { ticks: { color: '#CFC4FF', font:{size:9} }, grid: { color: '#6D3BFF22' } }
                }
            }
        });
        chartsCreados[key] = true;
    }
}
</script>

</body>
</html>