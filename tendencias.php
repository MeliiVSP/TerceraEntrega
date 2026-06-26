<?php
require_once 'config/conexion.php';

// Evolución de ventas globales por año
$por_año = $conn->query("SELECT CAST(year AS SIGNED) as anio, SUM(global_sales) as total FROM videojuegos WHERE year IS NOT NULL AND year != 'N/A' AND CAST(year AS SIGNED) BETWEEN 1980 AND 2016 GROUP BY anio ORDER BY anio ASC");
$años_labels = []; $años_data = [];
while($r = $por_año->fetch_assoc()) {
    $años_labels[] = $r['anio'];
    $años_data[] = round($r['total'], 2);
}

// Géneros más vendidos por año (top 5 géneros)
$top_generos = $conn->query("SELECT genre, SUM(global_sales) as total FROM videojuegos WHERE genre != '' GROUP BY genre ORDER BY total DESC LIMIT 5");
$generos_top = [];
while($r = $top_generos->fetch_assoc()) $generos_top[] = $r['genre'];

$generos_por_año = [];
foreach($generos_top as $gen) {
    $res = $conn->query("SELECT CAST(year AS SIGNED) as anio, SUM(global_sales) as total FROM videojuegos WHERE genre='".  $conn->real_escape_string($gen)."' AND year IS NOT NULL AND year != 'N/A' AND CAST(year AS SIGNED) BETWEEN 1980 AND 2016 GROUP BY anio ORDER BY anio ASC");
    $data = array_fill_keys($años_labels, 0);
    while($r = $res->fetch_assoc()) $data[$r['anio']] = round($r['total'], 2);
    $generos_por_año[$gen] = array_values($data);
}

// Plataformas más vendidas por año (top 5)
$top_plats = $conn->query("SELECT platform, SUM(global_sales) as total FROM videojuegos WHERE platform != '' GROUP BY platform ORDER BY total DESC LIMIT 5");
$plats_top = [];
while($r = $top_plats->fetch_assoc()) $plats_top[] = $r['platform'];

$plats_por_año = [];
foreach($plats_top as $plat) {
    $res = $conn->query("SELECT CAST(year AS SIGNED) as anio, SUM(global_sales) as total FROM videojuegos WHERE platform='". $conn->real_escape_string($plat)."' AND year IS NOT NULL AND year != 'N/A' AND CAST(year AS SIGNED) BETWEEN 1980 AND 2016 GROUP BY anio ORDER BY anio ASC");
    $data = array_fill_keys($años_labels, 0);
    while($r = $res->fetch_assoc()) $data[$r['anio']] = round($r['total'], 2);
    $plats_por_año[$plat] = array_values($data);
}

// Participación por región total
$regiones_res = $conn->query("SELECT SUM(na_sales) as na, SUM(eu_sales) as eu, SUM(jp_sales) as jp, SUM(other_sales) as other FROM videojuegos");
$reg = $regiones_res->fetch_assoc();

// Insight automático
$max_año_idx = array_search(max($años_data), $años_data);
$max_año = $años_labels[$max_año_idx];
$max_val = max($años_data);
$gen_dominante = $generos_top[0];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex | Tendencias</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        .insight-box {
            background: linear-gradient(135deg, #1E1247, #2a1660);
            border-radius: 16px;
            padding: 20px 24px;
            border-left: 4px solid #6D3BFF;
            margin-bottom: 12px;
            display: flex;
            align-items: flex-start;
            gap: 14px;
        }
        .insight-icon { font-size: 1.5rem; }
        .insight-text { color: #CFC4FF; line-height: 1.6; font-size: 0.93rem; }
        .insight-text strong { color: #fff; }
        .chart-container { position: relative; height: 300px; }
        .charts-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px; }
        .full-chart { margin-bottom: 32px; }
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
        <a href="tendencias.php" class="active">Tendencias</a>
        <a href="mapa.php"> Regiones</a>
        <a href="comparador.php">Comparador</a>
        <a href="acerca.php"> Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">Tendencias</div>
    </header>

    <!-- INSIGHTS -->
    <h2 class="section-title"> Insights automáticos</h2>
    <div style="margin-bottom:40px;">
        <div class="insight-box">
            <div class="insight-text">El año con <strong>mayor volumen de ventas</strong> fue <strong><?php echo $max_año; ?></strong> con un total de <strong><?php echo number_format($max_val, 2); ?>M</strong> en ventas globales.</div>
        </div>
        <div class="insight-box">
            <div class="insight-text">El género <strong><?php echo $gen_dominante; ?></strong> es el <strong>más vendido históricamente</strong>, dominando las listas de ventas a lo largo de los años.</div>
        </div>
        <div class="insight-box">
            <div class="insight-text"><strong>Norteamérica</strong> representa aproximadamente <strong><?php echo round($reg['na'] / ($reg['na']+$reg['eu']+$reg['jp']+$reg['other']) * 100, 1); ?>%</strong> de las ventas globales registradas, siendo la región más dominante.</div>
        </div>
        <div class="insight-box">
            <div class="insight-text">La plataforma <strong><?php echo $plats_top[0]; ?></strong> lidera en ventas totales, seguida de <strong><?php echo $plats_top[1]; ?></strong> y <strong><?php echo $plats_top[2]; ?></strong>.</div>
        </div>
    </div>

    <!-- EVOLUCIÓN GLOBAL -->
    <h2 class="section-title"> Evolución de ventas globales por año</h2>
    <div class="card full-chart">
        <div class="chart-container" style="height:320px;">
            <canvas id="chartEvolucion"></canvas>
        </div>
    </div>

    <!-- GÉNEROS Y PLATAFORMAS POR AÑO -->
    <div class="charts-grid">
        <div class="card">
            <h3 style="font-size:1rem; margin-bottom:16px; color:#CFC4FF;"> Top géneros por año</h3>
            <div class="chart-container">
                <canvas id="chartGeneros"></canvas>
            </div>
        </div>
        <div class="card">
            <h3 style="font-size:1rem; margin-bottom:16px; color:#CFC4FF;"> Top plataformas por año</h3>
            <div class="chart-container">
                <canvas id="chartPlataformas"></canvas>
            </div>
        </div>
    </div>

    <!-- PARTICIPACIÓN POR REGIÓN -->
    <h2 class="section-title">Participación por región</h2>
    <div class="charts-grid">
        <div class="card">
            <h3 style="font-size:1rem; margin-bottom:16px; color:#CFC4FF;">Distribución de ventas</h3>
            <div class="chart-container">
                <canvas id="chartRegiones"></canvas>
            </div>
        </div>
        <div class="card" style="display:flex; flex-direction:column; justify-content:center; gap:16px;">
            <?php
            $total_reg = $reg['na'] + $reg['eu'] + $reg['jp'] + $reg['other'];
            $regiones_info = [
                ['🇺🇸 Norteamérica', $reg['na'], '#FF6B6B'],
                ['🇪🇺 Europa', $reg['eu'], '#4ECDC4'],
                ['🇯🇵 Japón', $reg['jp'], '#45B7D1'],
                ['🌍 Otros', $reg['other'], '#96CEB4'],
            ];
            foreach($regiones_info as $ri):
                $pct = round($ri[1] / $total_reg * 100, 1);
            ?>
            <div>
                <div style="display:flex; justify-content:space-between; margin-bottom:6px;">
                    <span style="color:#CFC4FF; font-size:0.9rem;"><?php echo $ri[0]; ?></span>
                    <span style="color:#fff; font-weight:700;"><?php echo $pct; ?>%</span>
                </div>
                <div style="background:#120826; border-radius:20px; height:8px;">
                    <div style="background:<?php echo $ri[2]; ?>; width:<?php echo $pct; ?>%; height:8px; border-radius:20px;"></div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
    </div>

    <footer class="footer">
        <p><strong>GameDex</strong> · MVSP & HATA · 250626 · </p>
    </footer>
</main>

<script>
const colores = ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4','#FFEAA7','#DDA0DD','#98D8C8','#F7DC6F'];
const años = <?php echo json_encode($años_labels); ?>;

// Evolución global
new Chart(document.getElementById('chartEvolucion'), {
    type: 'line',
    data: {
        labels: años,
        datasets: [{
            label: 'Ventas globales (M)',
            data: <?php echo json_encode($años_data); ?>,
            borderColor: '#6D3BFF',
            backgroundColor: 'rgba(109,59,255,0.15)',
            fill: true,
            tension: 0.4,
            pointRadius: 3,
            pointBackgroundColor: '#8F6FFF'
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#CFC4FF' } } },
        scales: {
            x: { ticks: { color: '#CFC4FF', font:{size:10} }, grid: { color: '#6D3BFF11' } },
            y: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF22' } }
        }
    }
});

// Géneros por año
const generosData = <?php echo json_encode($generos_por_año); ?>;
new Chart(document.getElementById('chartGeneros'), {
    type: 'line',
    data: {
        labels: años,
        datasets: Object.keys(generosData).map((g, i) => ({
            label: g,
            data: generosData[g],
            borderColor: colores[i],
            backgroundColor: 'transparent',
            tension: 0.4,
            pointRadius: 2,
            borderWidth: 2
        }))
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#CFC4FF', font:{size:10}, boxWidth:12 } } },
        scales: {
            x: { ticks: { color: '#CFC4FF', font:{size:9} }, grid: { color: '#6D3BFF11' } },
            y: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF22' } }
        }
    }
});

// Plataformas por año
const platsData = <?php echo json_encode($plats_por_año); ?>;
new Chart(document.getElementById('chartPlataformas'), {
    type: 'line',
    data: {
        labels: años,
        datasets: Object.keys(platsData).map((p, i) => ({
            label: p,
            data: platsData[p],
            borderColor: colores[i],
            backgroundColor: 'transparent',
            tension: 0.4,
            pointRadius: 2,
            borderWidth: 2
        }))
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { labels: { color: '#CFC4FF', font:{size:10}, boxWidth:12 } } },
        scales: {
            x: { ticks: { color: '#CFC4FF', font:{size:9} }, grid: { color: '#6D3BFF11' } },
            y: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF22' } }
        }
    }
});

// Regiones dona
new Chart(document.getElementById('chartRegiones'), {
    type: 'doughnut',
    data: {
        labels: ['🇺🇸 Norteamérica', '🇪🇺 Europa', '🇯🇵 Japón', '🌍 Otros'],
        datasets: [{
            data: [<?php echo round($reg['na'],2); ?>, <?php echo round($reg['eu'],2); ?>, <?php echo round($reg['jp'],2); ?>, <?php echo round($reg['other'],2); ?>],
            backgroundColor: ['#FF6B6B','#4ECDC4','#45B7D1','#96CEB4'],
            borderWidth: 0
        }]
    },
    options: {
        responsive: true, maintainAspectRatio: false,
        plugins: { legend: { position: 'bottom', labels: { color: '#CFC4FF', font:{size:11}, boxWidth:12 } } }
    }
});
</script>

</body>
</html>