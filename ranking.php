<?php
require_once 'config/conexion.php';

// Top 10 global
$top10 = $conn->query("SELECT name, platform, global_sales, genre FROM videojuegos ORDER BY global_sales DESC LIMIT 10");
$top10_data = [];
while($r = $top10->fetch_assoc()) $top10_data[] = $r;

// Ventas por género
$por_genero = $conn->query("SELECT genre, SUM(global_sales) as total FROM videojuegos WHERE genre != '' GROUP BY genre ORDER BY total DESC LIMIT 8");
$genero_labels = []; $genero_data = [];
while($r = $por_genero->fetch_assoc()) {
    $genero_labels[] = $r['genre'];
    $genero_data[] = round($r['total'], 2);
}

// Ventas por plataforma
$por_plataforma = $conn->query("SELECT platform, SUM(global_sales) as total FROM videojuegos WHERE platform != '' GROUP BY platform ORDER BY total DESC LIMIT 8");
$plat_labels = []; $plat_data = [];
while($r = $por_plataforma->fetch_assoc()) {
    $plat_labels[] = $r['platform'];
    $plat_data[] = round($r['total'], 2);
}

// Evolución por región y año
$regiones = ['na' => 'na_sales', 'eu' => 'eu_sales', 'jp' => 'jp_sales', 'other' => 'other_sales'];
$evolucion = [];
foreach($regiones as $key => $campo) {
    $res = $conn->query("SELECT CAST(year AS SIGNED) as anio, SUM($campo) as total FROM videojuegos WHERE year IS NOT NULL AND year != 'N/A' AND CAST(year AS SIGNED) BETWEEN 1980 AND 2016 GROUP BY anio ORDER BY anio ASC");
    $años = []; $ventas = [];
    while($r = $res->fetch_assoc()) {
        $años[] = (int)$r['anio'];
        $ventas[] = round($r['total'], 2);
    }
    // Calcular predicción lineal simple
    $n = count($ventas);
    $sum_x = 0; $sum_y = 0; $sum_xy = 0; $sum_xx = 0;
    for($i = 0; $i < $n; $i++) {
        $sum_x += $i; $sum_y += $ventas[$i];
        $sum_xy += $i * $ventas[$i]; $sum_xx += $i * $i;
    }
    $m = ($n * $sum_xy - $sum_x * $sum_y) / ($n * $sum_xx - $sum_x * $sum_x + 0.0001);
    $b = ($sum_y - $m * $sum_x) / $n;

    // Predicciones 2017-2021
    $pred_años = [2017, 2018, 2019, 2020, 2021];
    $pred_ventas = [];
    for($i = 0; $i < 5; $i++) {
        $pred_ventas[] = round(max(0, $m * ($n + $i) + $b), 2);
    }

    // Estadísticas para explicación
    $max_val = max($ventas);
    $max_idx = array_search($max_val, $ventas);
    $max_año = $años[$max_idx];
    $ultimo = end($ventas);
    $primero = $ventas[0];
    $cambio = $primero > 0 ? round((($ultimo - $max_val) / $max_val) * 100, 1) : 0;
    $tendencia = $m > 0 ? 'crecimiento' : 'descenso';

    $evolucion[$key] = [
        'años' => $años,
        'ventas' => $ventas,
        'pred_años' => $pred_años,
        'pred_ventas' => $pred_ventas,
        'max_val' => $max_val,
        'max_año' => $max_año,
        'cambio' => $cambio,
        'tendencia' => $tendencia,
        'ultimo' => $ultimo
    ];
}

// Top 5 por región
$top_na = $conn->query("SELECT name, na_sales as ventas FROM videojuegos ORDER BY na_sales DESC LIMIT 5");
$top_eu = $conn->query("SELECT name, eu_sales as ventas FROM videojuegos ORDER BY eu_sales DESC LIMIT 5");
$top_jp = $conn->query("SELECT name, jp_sales as ventas FROM videojuegos ORDER BY jp_sales DESC LIMIT 5");
$na_data = []; while($r = $top_na->fetch_assoc()) $na_data[] = $r;
$eu_data = []; while($r = $top_eu->fetch_assoc()) $eu_data[] = $r;
$jp_data = []; while($r = $top_jp->fetch_assoc()) $jp_data[] = $r;
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex | Rankings</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        .ranking-item {
            display: flex;
            align-items: center;
            gap: 16px;
            padding: 14px 16px;
            border-radius: 12px;
            background: #120826;
            border: 1px solid #6D3BFF22;
            margin-bottom: 10px;
            transition: border 0.2s;
        }
        .ranking-item:hover { border-color: #6D3BFF; }
        .ranking-num { font-family: 'Poppins', sans-serif; font-size: 1.3rem; font-weight: 700; color: #6D3BFF; min-width: 36px; text-align: center; }
        .ranking-info { flex: 1; }
        .ranking-name { font-weight: 600; font-size: 0.95rem; margin-bottom: 4px; }
        .ranking-ventas { color: #8F6FFF; font-weight: 700; font-size: 1rem; white-space: nowrap; }
        .region-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; margin-bottom: 32px; }
        .region-card {
            background: #1E1247;
            border-radius: 16px;
            padding: 24px;
            border: 1px solid #6D3BFF22;
            cursor: pointer;
            transition: transform 0.2s, border 0.2s;
        }
        .region-card:hover { transform: translateY(-4px); border-color: #6D3BFF; }
        .region-item { display: flex; align-items: center; gap: 10px; padding: 10px 0; border-bottom: 1px solid #6D3BFF11; }
        .region-item:last-child { border-bottom: none; }
        .region-pos { color: #8F6FFF; font-weight: 700; min-width: 24px; }
        .region-name { font-size: 0.85rem; flex: 1; color: #CFC4FF; }
        .region-ventas { color: #8F6FFF; font-weight: 700; font-size: 0.85rem; }
        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px; }
        .chart-container { position: relative; height: 260px; }

        /* MODAL */
        .modal-overlay { display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 1000; align-items: center; justify-content: center; backdrop-filter: blur(4px); }
        .modal-overlay.active { display: flex; }
        .modal-box { background: #1E1247; border-radius: 20px; padding: 36px; max-width: 700px; width: 95%; border: 1px solid #6D3BFF55; position: relative; animation: modalIn 0.25s ease; max-height: 90vh; overflow-y: auto; }
        @keyframes modalIn { from { opacity: 0; transform: translateY(24px); } to { opacity: 1; transform: translateY(0); } }
        .modal-close { position: absolute; top: 14px; right: 14px; background: #6D3BFF; border: none; color: #fff; width: 32px; height: 32px; border-radius: 50%; cursor: pointer; font-size: 1rem; }
        .modal-title { font-family: 'Poppins', sans-serif; font-size: 1.4rem; font-weight: 700; margin-bottom: 8px; }
        .modal-explicacion { background: #120826; border-radius: 12px; padding: 16px 20px; color: #CFC4FF; line-height: 1.7; font-size: 0.92rem; margin: 16px 0; border-left: 3px solid #6D3BFF; }
        .modal-chart-container { position: relative; height: 300px; margin-top: 16px; }
        .modal-stats { display: grid; grid-template-columns: repeat(3, 1fr); gap: 16px; margin-top: 20px; padding-top: 20px; border-top: 1px solid #6D3BFF22; }
        .modal-stat { text-align: center; }
        .modal-stat-num { font-family: 'Poppins', sans-serif; font-size: 1.2rem; font-weight: 700; color: #8F6FFF; display: block; }
        .modal-stat-label { color: #CFC4FF; font-size: 0.78rem; }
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
        <a href="ranking.php" class="active"> Rankings</a>
        <a href="tendencias.php">Tendencias</a>
        <a href="mapa.php">Regiones</a>
        <a href="comparador.php">Comparador</a>
        <a href="acerca.php"> Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title"> Rankings</div>
    </header>

    <!-- TOP 10 GLOBAL -->
    <h2 class="section-title">Top 10 Juegos más vendidos</h2>
    <div style="margin-bottom:40px;">
        <?php foreach($top10_data as $i => $j): ?>
        <div class="ranking-item">
            <div class="ranking-num"><?php echo $i === 0 ? '🥇' : ($i === 1 ? '🥈' : ($i === 2 ? '🥉' : '#'.($i+1))); ?></div>
            <div class="ranking-info">
                <div class="ranking-name"><?php echo htmlspecialchars($j['name']); ?></div>
                <div style="display:flex; gap:8px; margin-top:4px;">
                    <span class="badge" style="font-size:0.72rem;"><?php echo $j['platform']; ?></span>
                    <span class="badge" style="font-size:0.72rem; background:#2a1660;"><?php echo $j['genre']; ?></span>
                </div>
            </div>
            <div class="ranking-ventas"><?php echo number_format($j['global_sales'], 2); ?>M</div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- GRÁFICAS GÉNERO Y PLATAFORMA -->
    <h2 class="section-title">Ventas por Género y Plataforma</h2>
    <div class="charts-grid">
        <div class="card">
            <h3 style="font-size:1rem; margin-bottom:16px; color:#CFC4FF;"> Por Género</h3>
            <div class="chart-container">
                <canvas id="chartGenero"></canvas>
            </div>
        </div>
        <div class="card">
            <h3 style="font-size:1rem; margin-bottom:16px; color:#CFC4FF;"> Por Plataforma</h3>
            <div class="chart-container">
                <canvas id="chartPlataforma"></canvas>
            </div>
        </div>
    </div>

    <!-- TOP POR REGIÓN (clickeable) -->
    <h2 class="section-title">Top 5 por Región <span style="font-size:0.8rem; color:#8F6FFF; font-weight:400;">· Haz clic para ver evolución</span></h2>
    <div class="region-grid">
        <div class="region-card" onclick="abrirRegion('na')">
            <h3 style="color:#8F6FFF; margin-bottom:16px; font-size:1rem;">🇺🇸 Norteamérica</h3>
            <?php foreach($na_data as $i => $j): ?>
            <div class="region-item">
                <span class="region-pos">#<?php echo $i+1; ?></span>
                <span class="region-name"><?php echo htmlspecialchars($j['name']); ?></span>
                <span class="region-ventas"><?php echo number_format($j['ventas'],2); ?>M</span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="region-card" onclick="abrirRegion('eu')">
            <h3 style="color:#8F6FFF; margin-bottom:16px; font-size:1rem;">🇪🇺 Europa</h3>
            <?php foreach($eu_data as $i => $j): ?>
            <div class="region-item">
                <span class="region-pos">#<?php echo $i+1; ?></span>
                <span class="region-name"><?php echo htmlspecialchars($j['name']); ?></span>
                <span class="region-ventas"><?php echo number_format($j['ventas'],2); ?>M</span>
            </div>
            <?php endforeach; ?>
        </div>
        <div class="region-card" onclick="abrirRegion('jp')">
            <h3 style="color:#8F6FFF; margin-bottom:16px; font-size:1rem;">🇯🇵 Japón</h3>
            <?php foreach($jp_data as $i => $j): ?>
            <div class="region-item">
                <span class="region-pos">#<?php echo $i+1; ?></span>
                <span class="region-name"><?php echo htmlspecialchars($j['name']); ?></span>
                <span class="region-ventas"><?php echo number_format($j['ventas'],2); ?>M</span>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <footer class="footer">
        <p><strong>GameDex</strong> · MVSP & HATA · 250626 ·</p>
    </footer>
</main>

<!-- MODAL -->
<div id="modal-overlay" class="modal-overlay" onclick="cerrarModal()">
    <div class="modal-box" onclick="event.stopPropagation()">
        <button class="modal-close" onclick="cerrarModal()">✕</button>
        <div id="modal-content"></div>
    </div>
</div>

<script>
const colores = ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4','#FFEAA7','#DDA0DD','#98D8C8','#F7DC6F'];
// Datos de regiones desde PHP
const regionData = <?php echo json_encode([
    'na' => $evolucion['na'],
    'eu' => $evolucion['eu'],
    'jp' => $evolucion['jp'],
    'other' => $evolucion['other']
]); ?>;

const regionInfo = {
    'na': { nombre: '🇺🇸 Norteamérica', campo: 'na_sales' },
    'eu': { nombre: '🇪🇺 Europa',        campo: 'eu_sales' },
    'jp': { nombre: '🇯🇵 Japón',         campo: 'jp_sales' },
    'other': { nombre: ' Otros',       campo: 'other_sales' }
};

let modalChart = null;

function abrirRegion(key) {
    const d = regionData[key];
    const info = regionInfo[key];
    const cambioAbs = Math.abs(d.cambio);
    const dir = d.cambio < 0 ? 'bajada' : 'subida';

    const explicacion = `${info.nombre} alcanzó su pico máximo en <strong>${d.max_año}</strong> con <strong>${d.max_val}M</strong> en ventas. 
    Desde ese punto ha mostrado una tendencia de <strong>${d.tendencia}</strong>, registrando un cambio del <strong>${cambioAbs}%</strong> hasta 2016. 
    Según la proyección lineal basada en datos históricos, se estima que las ventas continuarán con esta tendencia hacia 2021, 
    llegando aproximadamente a <strong>${d.pred_ventas[d.pred_ventas.length-1]}M</strong> para ese año.`;

    document.getElementById('modal-content').innerHTML = `
        <h2 class="modal-title">${info.nombre}</h2>
        <div class="modal-explicacion"> ${explicacion}</div>
        <canvas id="modalChart" style="max-height:300px;"></canvas>
        <div class="modal-stats">
            <div class="modal-stat">
                <span class="modal-stat-num">${d.max_val}M</span>
                <span class="modal-stat-label">Pico máximo (${d.max_año})</span>
            </div>
            <div class="modal-stat">
                <span class="modal-stat-num">${d.ultimo}M</span>
                <span class="modal-stat-label">Último registro (2016)</span>
            </div>
            <div class="modal-stat">
                <span class="modal-stat-num">${d.pred_ventas[4]}M</span>
                <span class="modal-stat-label">Predicción 2021</span>
            </div>
        </div>
    `;

    document.getElementById('modal-overlay').classList.add('active');

    if(modalChart) modalChart.destroy();

    const allYears = [...d.años, ...d.pred_años];
 const allReal  = [...d.ventas, null, null, null, null, null];
 const ultimoReal = d.ventas[d.ventas.length - 1];
 const allPred  = [...new Array(d.ventas.length - 1).fill(null), ultimoReal, ...d.pred_ventas]; 
    modalChart = new Chart(document.getElementById('modalChart'), {
        type: 'line',
        data: {
            labels: allYears,
            datasets: [
                {
                    label: 'Ventas reales',
                    data: allReal,
                    borderColor: '#6D3BFF',
                    backgroundColor: 'rgba(109,59,255,0.15)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 3,
                    spanGaps: false
                },
                {
                    label: 'Predicción',
                    data: allPred,
                    borderColor: '#8F6FFF',
                    borderDash: [6, 4],
                    backgroundColor: 'rgba(143,111,255,0.08)',
                    fill: true,
                    tension: 0.4,
                    pointRadius: 4,
                    pointStyle: 'triangle',
                    spanGaps: false
                }
            ]
        },
        options: {
            responsive: true,
            plugins: {
                legend: { labels: { color: '#CFC4FF', font: { size: 11 } } }
            },
            scales: {
                x: { ticks: { color: '#CFC4FF', font: { size: 10 } }, grid: { color: '#6D3BFF11' } },
                y: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF22' } }
            }
        }
    });
}

function cerrarModal() {
    document.getElementById('modal-overlay').classList.remove('active');
    if(modalChart) { modalChart.destroy(); modalChart = null; }
}

document.addEventListener('keydown', e => { if(e.key === 'Escape') cerrarModal(); });

// Gráfica género
new Chart(document.getElementById('chartGenero'), {
    type: 'doughnut',
    data: {
        labels: <?php echo json_encode($genero_labels); ?>,
        datasets: [{ data: <?php echo json_encode($genero_data); ?>, backgroundColor: colores, borderWidth: 0 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'right', labels: { color: '#CFC4FF', font: { size: 11 }, boxWidth: 12 } } }
    }
});

// Gráfica plataforma
new Chart(document.getElementById('chartPlataforma'), {
    type: 'bar',
    data: {
        labels: <?php echo json_encode($plat_labels); ?>,
        datasets: [{ label: 'Ventas (M)', data: <?php echo json_encode($plat_data); ?>, backgroundColor: colores, borderRadius: 8, borderWidth: 0 }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { display: false } },
        scales: {
            x: { ticks: { color: '#CFC4FF', font: { size: 10 } }, grid: { color: '#6D3BFF11' } },
            y: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF22' } }
        }
    }
});
</script>

</body>
</html>