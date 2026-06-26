<?php
class MotorGameDex {
    private $conn;

    public function __construct($host, $user, $pass, $db) {
        $this->conn = @new mysqli($host, $user, $pass, $db);
        if ($this->conn->connect_error) {
            die("Error crítico de conexión a MySQL: " . $this->conn->connect_error);
        }
        $this->conn->set_charset("utf8");
    }

    public function getConexion() {
        return $this->conn;
    }

    public function construirWhere($busqueda, $filtro_anio, $filtro_plat) {
        $condiciones = ["1=1"];

        if ($busqueda !== '') {
            $b = $this->conn->real_escape_string($busqueda);
            $condiciones[] = "(nombre LIKE '%$b%' OR plataforma LIKE '%$b%' OR genero LIKE '%$b%')";
        }

        if ($filtro_anio === 'last20')     $condiciones[] = "anio >= 2004 AND anio != 'N/A'";
        elseif ($filtro_anio === 'last10') $condiciones[] = "anio >= 2014 AND anio != 'N/A'";
        elseif ($filtro_anio === 'retro')  $condiciones[] = "anio < 2000  AND anio != 'N/A'";

        if ($filtro_plat !== '' && $filtro_plat !== 'all') {
            $p = $this->conn->real_escape_string($filtro_plat);
            $condiciones[] = "plataforma = '$p'";
        }

        return implode(" AND ", $condiciones);
    }

    public function obtenerKPIs($where) {
        $r_kpi = $this->conn->query("SELECT COUNT(*) as total, ROUND(SUM(ventas_globales),2) as suma FROM ventas_videojuegos WHERE $where");
        return $r_kpi ? $r_kpi->fetch_assoc() : ['total' => 0, 'suma' => 0];
    }

    public function obtenerGeneroTop($where) {
        $r_gt = $this->conn->query("SELECT genero FROM ventas_videojuegos WHERE $where GROUP BY genero ORDER BY SUM(ventas_globales) DESC LIMIT 1");
        return ($r_gt && $r_gt->num_rows > 0) ? $r_gt->fetch_assoc()['genero'] : '—';
    }

    public function buscarJuegos($where, $limite = 200) {
        $sql = "SELECT * FROM ventas_videojuegos WHERE $where ORDER BY ventas_globales DESC LIMIT $limite";
        return $this->conn->query($sql);
    }

    public function cerrar() {
        if ($this->conn) {
            $this->conn->close();
        }
    }
}

$host = 'localhost';
$user = 'root';               
$pass = '12345'; 
$db   = 'gamedex';

$motor = new MotorGameDex($host, $user, $pass, $db);
$conn  = $motor->getConexion();

$busqueda    = isset($_GET['q'])    ? trim($_GET['q']) : '';
$filtro_anio = isset($_GET['anio']) ? $_GET['anio'] : 'all';
$filtro_plat = isset($_GET['plat']) ? $_GET['plat'] : 'all';

$where = $motor->construirWhere($busqueda, $filtro_anio, $filtro_plat);

if (isset($_GET['export']) && $_GET['export'] === 'xml') {
    header('Content-Type: text/xml; charset=utf-8');
    header('Content-Disposition: attachment; filename="FIMA_GameDex_Reporte.xml"');
    
    echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
    echo "<gamedex_data_warehouse>\n";
    echo "  <metadata>\n";
    echo "    <fuente>FIMA GameDex - Consultoria Analitica</fuente>\n";
    echo "    <filtros_aplicados>Busqueda: '$busqueda', Anio: '$filtro_anio', Consola: '$filtro_plat'</filtros_aplicados>\n";
    echo "  </metadata>\n";
    echo "  <videojuegos>\n";
    
    $resXML = $motor->buscarJuegos($where, 500);
    if ($resXML) {
        while ($r = $resXML->fetch_assoc()) {
            echo "    <item>\n";
            echo "      <ranking>" . htmlspecialchars($r['rank_id'] ?? '') . "</ranking>\n";
            echo "      <titulo>" . htmlspecialchars($r['nombre'] ?? '') . "</titulo>\n";
            echo "      <plataforma>" . htmlspecialchars($r['plataforma'] ?? '') . "</plataforma>\n";
            echo "      <anio_lanzamiento>" . htmlspecialchars($r['anio'] ?? '') . "</anio_lanzamiento>\n";
            echo "      <genero>" . htmlspecialchars($r['genero'] ?? '') . "</genero>\n";
            echo "      <ventas_millones>" . htmlspecialchars($r['ventas_globales'] ?? '') . "</ventas_millones>\n";
            echo "    </item>\n";
        }
    }
    echo "  </videojuegos>\n";
    echo "</gamedex_data_warehouse>";
    $motor->cerrar();
    exit;
}

if (isset($_GET['ajax'])) {
    header('Content-Type: application/json');

    $kpi = $motor->obtenerKPIs($where);
    $gt  = $motor->obtenerGeneroTop($where);

    $r_g = $conn->query("SELECT genero, ROUND(SUM(ventas_globales),2) as total FROM ventas_videojuegos WHERE $where AND genero IS NOT NULL GROUP BY genero ORDER BY total DESC LIMIT 8");
    $generos = [];
    if ($r_g) while ($row = $r_g->fetch_assoc()) $generos[] = $row;

    $r_p = $conn->query("SELECT plataforma, ROUND(SUM(ventas_globales),2) as total FROM ventas_videojuegos WHERE $where AND plataforma IS NOT NULL GROUP BY plataforma ORDER BY total DESC LIMIT 8");
    $plats = [];
    if ($r_p) while ($row = $r_p->fetch_assoc()) $plats[] = $row;

    $r_a = $conn->query("SELECT anio, ROUND(SUM(ventas_globales),2) as total FROM ventas_videojuegos WHERE $where AND anio != 'N/A' AND anio IS NOT NULL GROUP BY anio ORDER BY anio ASC");
    $anios = [];
    if ($r_a) while ($row = $r_a->fetch_assoc()) $anios[] = $row;

    echo json_encode([
        'kpi'       => $kpi,
        'genero'    => $generos,
        'plat'      => $plats,
        'anio'      => $anios,
        'genre_top' => $gt,
    ]);
    $motor->cerrar();
    exit;
}

$resultado      = $motor->buscarJuegos($where, 200);
$kpi_init       = $motor->obtenerKPIs($where);
$genre_top_init = $motor->obtenerGeneroTop($where);

$motor->cerrar();

function getGenreBadgeColor($genre) {
    $g = strtolower($genre);
    if (in_array($g, ['action','shooter','fighting']))           return 'badge-red';
    if (in_array($g, ['sports','racing']))                       return 'badge-blue';
    if (in_array($g, ['role-playing','platform','adventure']))   return 'badge-amber';
    return 'badge-teal';
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Base de Datos | FIMA GameDex</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    <style>
        .charts-grid { display:grid; grid-template-columns:1fr 1fr; gap:20px; margin-bottom:20px; }
        .chart-full  { grid-column:1/-1; }
        .chart-head  { display:flex; justify-content:space-between; align-items:flex-start; margin-bottom:16px; }
        .chart-title { font-size:12px; font-weight:500; letter-spacing:.1em; color:var(--t3); text-transform:uppercase; }
        .chart-sub   { font-size:11px; color:var(--t3); margin-top:3px; }
        .chart-wrap  { position:relative; height:230px; }
        .chart-wrap-lg { position:relative; height:200px; }

        .updating-dot {
            width: 7px; height: 7px;
            border-radius: 50%;
            background: var(--teal);
            display: inline-block;
            margin-left: 6px;
            opacity: 0;
            transition: opacity .2s;
        }
        .updating-dot.active { opacity: 1; animation: blink .6s infinite; }
        @keyframes blink { 0%,100%{opacity:1} 50%{opacity:.2} }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="brand-icon">
        <svg width="32" height="32" viewBox="0 0 52 52"><polygon points="26,6 42,16 42,36 26,46 10,36 10,16" fill="none" stroke="#00d4aa" stroke-width="2"/><circle cx="26" cy="26" r="3" fill="#00d4aa"/></svg>
    </div>
    <div style="height:0.5px;width:32px;background:var(--border);margin:4px 0;"></div>
    <a href="index.php" class="nav-icon" title="Inicio">
        <svg viewBox="0 0 24 24" fill="none" stroke="#8892b4" stroke-width="1.5"><rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/></svg>
    </a>
    <a href="mapa.php" class="nav-icon" title="Visor Global">
        <svg viewBox="0 0 24 24" fill="none" stroke="#8892b4" stroke-width="1.5"><circle cx="11" cy="11" r="7"/><path d="M16.5 16.5L21 21"/></svg>
    </a>
    <a href="datos.php" class="nav-icon active" title="Base de Datos">
        <svg viewBox="0 0 24 24" fill="none" stroke="#00d4aa" stroke-width="1.5"><path d="M9 17H4a1 1 0 01-1-1V4a1 1 0 011-1h16a1 1 0 011 1v7"/><path d="M8 21h8m-4-4v4"/><path d="M7 8h10M7 12h6"/></svg>
    </a>
</aside>

<main class="main-content">
    <header class="topbar">
        <div>
            <div class="topbar-title">Explorador GameDex <span class="updating-dot" id="dot"></span></div>
            <div style="font-size:11px;color:var(--t3);">Consulta y segmentación del Data Warehouse</div>
        </div>
        <div>
            <a href="datos.php?export=xml&q=<?php echo urlencode($busqueda); ?>&anio=<?php echo urlencode($filtro_anio); ?>&plat=<?php echo urlencode($filtro_plat); ?>" class="btn btn-primary" style="background:#f5a623;color:#000;font-weight:bold;">
                <svg viewBox="0 0 24 24" width="14" height="14" stroke="currentColor" stroke-width="2" fill="none" style="display:inline;vertical-align:-2px;margin-right:4px;"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"></path><polyline points="7 10 12 15 17 10"></polyline><line x1="12" y1="15" x2="12" y2="3"></line></svg>
                Extraer XML
            </a>
        </div>
    </header>

    <div class="content">

        <div class="grid3">
            <div class="card-sm">
                <div class="kpi-lbl">Juegos Filtrados</div>
                <div class="kpi-val" id="kpi-total"><?php echo number_format($kpi_init['total'] ?? 0); ?></div>
            </div>
            <div class="card-sm">
                <div class="kpi-lbl">Ventas Globales (M)</div>
                <div class="kpi-val" id="kpi-ventas"><?php echo number_format((float)($kpi_init['suma'] ?? 0), 2); ?></div>
            </div>
            <div class="card-sm">
                <div class="kpi-lbl">Género Top</div>
                <div class="kpi-val" id="kpi-genero" style="color:var(--teal);font-size:20px;"><?php echo htmlspecialchars($genre_top_init); ?></div>
            </div>
        </div>

        <form id="filter-form" method="GET" action="datos.php" class="filter-row">
            <select name="anio" id="f-anio">
                <option value="all"    <?php if($filtro_anio==='all')    echo 'selected';?>>Todos los años</option>
                <option value="last20" <?php if($filtro_anio==='last20') echo 'selected';?>>Últimos 20 años</option>
                <option value="last10" <?php if($filtro_anio==='last10') echo 'selected';?>>Últimos 10 años</option>
                <option value="retro"  <?php if($filtro_anio==='retro')  echo 'selected';?>>Clásicos (Antes 2000)</option>
            </select>
            
            <select name="plat" id="f-plat">
                <option value="all"  <?php if($filtro_plat==='all')  echo 'selected';?>>Todas las consolas</option>
                <option value="PS2"  <?php if($filtro_plat==='PS2')  echo 'selected';?>>PS2</option>
                <option value="X360" <?php if($filtro_plat==='X360') echo 'selected';?>>X360</option>
                <option value="PS3"  <?php if($filtro_plat==='PS3')  echo 'selected';?>>PS3</option>
                <option value="Wii"  <?php if($filtro_plat==='Wii')  echo 'selected';?>>Wii</option>
                <option value="DS"   <?php if($filtro_plat==='DS')   echo 'selected';?>>DS</option>
                <option value="PS4"  <?php if($filtro_plat==='PS4')  echo 'selected';?>>PS4</option>
                <option value="PC"   <?php if($filtro_plat==='PC')   echo 'selected';?>>PC</option>
            </select>

            <input type="text" name="q" id="f-q"
                   placeholder="Buscar título o palabra clave..."
                   value="<?php echo htmlspecialchars($busqueda); ?>"
                   style="flex:1;min-width:180px;">

            <button type="submit" class="btn btn-primary">Aplicar Filtros</button>
            <a href="datos.php" class="btn btn-ghost">Restablecer</a>
        </form>

        <div class="charts-grid">
            <div class="card">
                <div class="chart-head">
                    <div><div class="chart-title">Ventas por Género</div><div class="chart-sub">Millones · Top 8</div></div>
                    <span class="badge badge-teal">Género</span>
                </div>
                <div class="chart-wrap"><canvas id="chartGenero"></canvas></div>
            </div>

            <div class="card">
                <div class="chart-head">
                    <div><div class="chart-title">Ventas por Plataforma</div><div class="chart-sub">Millones · Top 8</div></div>
                    <span class="badge badge-blue">Plataforma</span>
                </div>
                <div class="chart-wrap"><canvas id="chartPlataforma"></canvas></div>
            </div>

            <div class="card chart-full">
                <div class="chart-head">
                    <div><div class="chart-title">Evolución Histórica de Ventas</div><div class="chart-sub">Ventas globales acumuladas por año · Millones</div></div>
                    <span class="badge badge-amber">Tendencia</span>
                </div>
                <div class="chart-wrap-lg"><canvas id="chartAnio"></canvas></div>
            </div>
        </div>

        <div class="card" style="padding:0;overflow:hidden;">
            <div style="overflow-x:auto;max-height:60vh;">
                <table>
                    <thead>
                        <tr>
                            <th>Rank</th><th>Nombre</th><th>Plataforma</th>
                            <th>Año</th><th>Género</th><th>Ventas (M)</th>
                        </tr>
                    </thead>
                    <tbody id="tabla-body">
                    <?php
                    if ($resultado && $resultado->num_rows > 0) {
                        while ($row = $resultado->fetch_assoc()) {
                            $bc = getGenreBadgeColor($row['genero'] ?? '');
                    ?>
                        <tr>
                            <td><?php echo htmlspecialchars($row['rank_id'] ?? '-'); ?></td>
                            <td><strong><?php echo htmlspecialchars($row['nombre'] ?? ''); ?></strong></td>
                            <td><?php echo htmlspecialchars($row['plataforma'] ?? ''); ?></td>
                            <td><?php echo htmlspecialchars($row['anio'] ?? ''); ?></td>
                            <td><span class="badge <?php echo $bc; ?>"><?php echo htmlspecialchars($row['genero'] ?? ''); ?></span></td>
                            <td class="highlight"><?php echo htmlspecialchars($row['ventas_globales'] ?? '0.00'); ?></td>
                        </tr>
                    <?php 
                        }
                    } elseif (!$resultado) { 
                        echo "<tr><td colspan='6' style='text-align:center;padding:30px;color:#ff4e6a;font-weight:bold;'>⚠️ Error SQL: Verifica que tu tabla en MySQL se llame exactamente 'ventas_videojuegos'.</td></tr>";
                    } else { 
                        echo "<tr><td colspan='6' style='text-align:center;padding:30px;'>No se encontraron videojuegos con estos filtros combinados</td></tr>"; 
                    } 
                    ?>
                    </tbody>
                </table>
            </div>
        </div>

    </div>
</main>

<script>
const PAL      = ['#00d4aa','#4488ff','#f5a623','#8b5cf6','#ff4e6a','#14b8a6','#f97316','#6366f1'];
const gridClr  = 'rgba(255,255,255,0.05)';
const tickClr  = '#4a5580';
const baseFont = { family:"'Exo 2', sans-serif", size:11 };
const tipCfg   = {
    backgroundColor:'#111628', borderColor:'#1e2a48', borderWidth:1,
    titleColor:'#e4e8f4', bodyColor:'#8892b4', padding:10, cornerRadius:8
};

const cGenero = new Chart(document.getElementById('chartGenero'), {
    type: 'bar',
    data: { labels:[], datasets:[{ label:'Ventas (M)', data:[], backgroundColor:PAL, borderRadius:4, borderSkipped:false }] },
    options: {
        indexAxis:'y', responsive:true, maintainAspectRatio:false,
        plugins:{ legend:{display:false}, tooltip:tipCfg },
        scales:{
            x:{ grid:{color:gridClr}, ticks:{color:tickClr,font:baseFont}, border:{color:'transparent'} },
            y:{ grid:{display:false},  ticks:{color:'#8892b4',font:baseFont}, border:{color:'transparent'} }
        }
    }
});

const cPlat = new Chart(document.getElementById('chartPlataforma'), {
    type: 'doughnut',
    data: { labels:[], datasets:[{ data:[], backgroundColor:PAL, borderWidth:0, hoverOffset:6 }] },
    options: {
        responsive:true, maintainAspectRatio:false, cutout:'60%',
        plugins:{
            legend:{ position:'right', labels:{color:'#8892b4',font:baseFont,boxWidth:10,padding:10} },
            tooltip:{ ...tipCfg, callbacks:{ label: ctx => ` ${ctx.label}: ${ctx.parsed} M` } }
        }
    }
});

const cAnio = new Chart(document.getElementById('chartAnio'), {
    type: 'line',
    data: { labels:[], datasets:[{
        label:'Ventas (M)', data:[],
        borderColor:'#00d4aa', backgroundColor:'rgba(0,212,170,0.07)',
        pointBackgroundColor:'#00d4aa', pointRadius:3, pointHoverRadius:6,
        fill:true, tension:0.4, borderWidth:2
    }]},
    options: {
        responsive:true, maintainAspectRatio:false,
        plugins:{ legend:{display:false}, tooltip:tipCfg },
        scales:{
            x:{ grid:{color:gridClr}, ticks:{color:tickClr,font:baseFont,maxTicksLimit:14}, border:{color:'transparent'} },
            y:{ grid:{color:gridClr}, ticks:{color:tickClr,font:baseFont}, border:{color:'transparent'} }
        }
    }
});

function applyData(data) {
    if(!data || !data.kpi) return;
    document.getElementById('kpi-total').textContent  = parseInt(data.kpi.total).toLocaleString('es-MX');
    document.getElementById('kpi-ventas').textContent = parseFloat(data.kpi.suma).toLocaleString('es-MX',{minimumFractionDigits:2});
    document.getElementById('kpi-genero').textContent = data.genre_top;

    cGenero.data.labels              = data.genero.map(g => g.genero);
    cGenero.data.datasets[0].data    = data.genero.map(g => parseFloat(g.total));
    cGenero.update('active');

    cPlat.data.labels              = data.plat.map(p => p.plataforma);
    cPlat.data.datasets[0].data    = data.plat.map(p => parseFloat(p.total));
    cPlat.update('active');

    cAnio.data.labels             = data.anio.map(a => a.anio);
    cAnio.data.datasets[0].data   = data.anio.map(a => parseFloat(a.total));
    cAnio.update('active');
}

let debounceTimer = null;
const dot = document.getElementById('dot');

function fetchCharts(q, anio, plat) {
    dot.classList.add('active');
    const url = `datos.php?ajax=1&q=${encodeURIComponent(q)}&anio=${encodeURIComponent(anio)}&plat=${encodeURIComponent(plat)}`;
    fetch(url)
        .then(r => r.json())
        .then(data => { applyData(data); dot.classList.remove('active'); })
        .catch(() => dot.classList.remove('active'));
}

const fQ    = document.getElementById('f-q');
const fAnio = document.getElementById('f-anio');
const fPlat = document.getElementById('f-plat');

fQ.addEventListener('input', () => {
    clearTimeout(debounceTimer);
    debounceTimer = setTimeout(() => fetchCharts(fQ.value, fAnio.value, fPlat.value), 350);
});

fAnio.addEventListener('change', () => fetchCharts(fQ.value, fAnio.value, fPlat.value));
fPlat.addEventListener('change', () => fetchCharts(fQ.value, fAnio.value, fPlat.value));

fetchCharts(
    <?php echo json_encode($busqueda); ?>,
    <?php echo json_encode($filtro_anio); ?>,
    <?php echo json_encode($filtro_plat); ?>
);
</script>

</body>
</html>
?>