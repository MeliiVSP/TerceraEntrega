<?php
require_once 'config/conexion.php';

// Busqueda AJAX
if(isset($_GET['buscar'])) {
    $q = $conn->real_escape_string(trim($_GET['buscar']));
    $res = $conn->query("SELECT id, name, platform, year FROM videojuegos WHERE name LIKE '%$q%' ORDER BY global_sales DESC LIMIT 10");
    $resultados = [];
    while($r = $res->fetch_assoc()) $resultados[] = $r;
    echo json_encode($resultados);
    exit;
}

// Top 10
$top10 = $conn->query("SELECT id, name, platform, year, global_sales FROM videojuegos ORDER BY global_sales DESC LIMIT 10");
$top10_data = [];
while($r = $top10->fetch_assoc()) $top10_data[] = $r;

// Total para aleatorio
$total = $conn->query("SELECT COUNT(*) as total FROM videojuegos")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex | Comparador</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/Chart.js/4.4.0/chart.umd.min.js"></script>
    <style>
        .comparador-grid {
            display: grid;
            grid-template-columns: 1fr auto 1fr;
            gap: 20px;
            align-items: start;
            margin-bottom: 24px;
        }
        .vs-badge {
            background: #6D3BFF;
            color: white;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1.2rem;
            width: 48px; height: 48px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-top: 40px;
        }
        .selector-box {
            background: #1E1247;
            border-radius: 16px;
            padding: 24px;
            border: 1px solid #6D3BFF22;
        }
        .selector-label {
            font-family: 'Poppins', sans-serif;
            font-weight: 600;
            margin-bottom: 12px;
            font-size: 0.95rem;
            color: #CFC4FF;
        }

        /* TABS */
        .tabs {
            display: flex;
            gap: 6px;
            margin-bottom: 14px;
        }
        .tab {
            padding: 6px 14px;
            border-radius: 20px;
            font-size: 0.8rem;
            cursor: pointer;
            border: 1px solid #6D3BFF44;
            color: #CFC4FF;
            background: transparent;
            transition: all 0.2s;
        }
        .tab.active { background: #6D3BFF; color: #fff; border-color: #6D3BFF; }
        .tab-content { display: none; }
        .tab-content.active { display: block; }

        /* TOP 10 */
        .top10-list { display: flex; flex-direction: column; gap: 6px; max-height: 240px; overflow-y: auto; }
        .top10-item {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 8px 12px;
            border-radius: 8px;
            background: #120826;
            cursor: pointer;
            border: 1px solid transparent;
            transition: all 0.15s;
        }
        .top10-item:hover { border-color: #6D3BFF; background: #1E1247; }
        .top10-item.seleccionado { border-color: #6D3BFF; background: #2a1660; }
        .top10-pos { color: #6D3BFF; font-weight: 700; min-width: 24px; font-size: 0.85rem; }
        .top10-name { flex: 1; font-size: 0.85rem; font-weight: 600; }
        .top10-info { color: #8F6FFF; font-size: 0.75rem; }

        /* BÚSQUEDA */
        .search-input {
            width: 100%;
            background: #120826;
            border: 1px solid #6D3BFF44;
            border-radius: 10px;
            padding: 10px 14px;
            color: #fff;
            font-size: 0.9rem;
            outline: none;
            margin-bottom: 8px;
            box-sizing: border-box;
        }
        .search-input:focus { border-color: #6D3BFF; }
        .search-results {
            background: #120826;
            border-radius: 10px;
            border: 1px solid #6D3BFF22;
            max-height: 180px;
            overflow-y: auto;
            display: none;
        }
        .search-result-item {
            padding: 10px 14px;
            cursor: pointer;
            border-bottom: 1px solid #6D3BFF11;
            transition: background 0.15s;
        }
        .search-result-item:hover { background: #1E1247; }
        .search-result-item:last-child { border-bottom: none; }
        .result-name { font-size: 0.9rem; font-weight: 600; }
        .result-sub { font-size: 0.78rem; color: #8F6FFF; }

        /* SORPRÉNDEME */
        .sorprendeme-box { text-align: center; padding: 16px 0; }
        .btn-sorpresa {
            background: linear-gradient(135deg, #6D3BFF, #8F6FFF);
            color: white;
            border: none;
            padding: 12px 24px;
            border-radius: 12px;
            cursor: pointer;
            font-size: 0.95rem;
            font-weight: 600;
            font-family: 'Inter', sans-serif;
            transition: all 0.2s;
            width: 100%;
            margin-bottom: 10px;
        }
        .btn-sorpresa:hover { transform: translateY(-2px); filter: brightness(1.1); }

        /* JUEGO SELECCIONADO */
        .juego-seleccionado {
            background: #120826;
            border-radius: 10px;
            padding: 14px;
            margin-top: 12px;
            border: 1px solid #6D3BFF44;
            display: none;
        }
        .juego-seleccionado.visible { display: block; }
        .juego-sel-nombre { font-weight: 700; font-size: 1rem; margin-bottom: 4px; color: #fff; }
        .juego-sel-info { color: #8F6FFF; font-size: 0.82rem; }

        /* RESULTADO */
        .comparacion-section { display: none; animation: fadeIn 0.4s ease; }
        .comparacion-section.visible { display: block; }
        @keyframes fadeIn { from { opacity:0; transform:translateY(10px); } to { opacity:1; transform:translateY(0); } }

        .tabla-comparacion {
            background: #1E1247;
            border-radius: 16px;
            overflow: hidden;
            margin-bottom: 32px;
            border: 1px solid #6D3BFF22;
        }
        .tabla-row {
            display: grid;
            grid-template-columns: 1fr 1.5fr 1fr;
            border-bottom: 1px solid #6D3BFF11;
        }
        .tabla-row:last-child { border-bottom: none; }
        .tabla-cell {
            padding: 14px 20px;
            display: flex;
            align-items: center;
            font-size: 0.9rem;
        }
        .tabla-cell.centro {
            justify-content: center;
            color: #CFC4FF;
            font-size: 0.82rem;
            background: #120826;
            font-weight: 600;
        }
        .tabla-cell.ganador { color: #FFEAA7; font-weight: 700; }
        .tabla-header {
            background: #6D3BFF;
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 0.95rem;
        }
        .chart-comparacion { position: relative; height: 300px; }
        .charts-comp-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 24px; margin-bottom: 32px; }
        .veredicto-box {
            background: linear-gradient(135deg, #1E1247, #2a1660);
            border-radius: 16px;
            padding: 28px;
            border: 1px solid #6D3BFF44;
            margin-bottom: 32px;
            text-align: center;
        }
        .veredicto-titulo { font-family: 'Poppins', sans-serif; font-size: 1.1rem; font-weight: 700; margin-bottom: 12px; color: #CFC4FF; }
        .veredicto-ganador { font-family: 'Poppins', sans-serif; font-size: 1.8rem; font-weight: 700; color: #FFEAA7; margin-bottom: 8px; }
        .veredicto-texto { color: #CFC4FF; font-size: 0.9rem; line-height: 1.6; }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="img/logo.png" alt="GameDex" style="width:120px; border-radius:12px;">
    </div>
    <nav>
        <a href="index.php">Inicio</a>
        <a href="juegos.php">Juegos</a>
        <a href="ranking.php">Rankings</a>
        <a href="tendencias.php">Tendencias</a>
        <a href="mapa.php">Regiones</a>
        <a href="comparador.php" class="active">Comparador</a>
        <a href="acerca.php">Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">Comparador de Juegos</div>
    </header>

    <div class="comparador-grid">
        <!-- JUEGO 1 -->
        <div class="selector-box">
            <div class="selector-label">🎮 Juego 1</div>
            <div class="tabs">
                <button class="tab active" onclick="cambiarTab(1,'top10')">Top 10</button>
                <button class="tab" onclick="cambiarTab(1,'buscar')">Buscar</button>
                <button class="tab" onclick="cambiarTab(1,'sorpresa')">Sorpréndeme</button>
            </div>

            <!-- TOP 10 -->
            <div class="tab-content active" id="tab1-top10">
                <div class="top10-list">
                    <?php foreach($top10_data as $i => $j): ?>
                    <div class="top10-item" id="top1-<?php echo $j['id']; ?>" onclick="seleccionar(1, <?php echo $j['id']; ?>, '<?php echo addslashes($j['name']); ?>', '<?php echo $j['platform']; ?>', '<?php echo $j['year']; ?>')">
                        <span class="top10-pos">#<?php echo $i+1; ?></span>
                        <span class="top10-name"><?php echo htmlspecialchars($j['name']); ?></span>
                        <span class="top10-info"><?php echo $j['platform']; ?> · <?php echo number_format($j['global_sales'],1); ?>M</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- BÚSQUEDA -->
            <div class="tab-content" id="tab1-buscar">
                <input type="text" class="search-input" id="search1" placeholder="Escribe el nombre del juego..." autocomplete="off">
                <div class="search-results" id="results1"></div>
            </div>

            <!-- SORPRÉNDEME -->
            <div class="tab-content" id="tab1-sorpresa">
                <div class="sorprendeme-box">
                    <button class="btn-sorpresa" onclick="sorprendeme(1)"> ¡Elige un juego aleatorio!</button>
                    <p style="color:#CFC4FF; font-size:0.8rem;">Se elegirá un juego al azar de los <?php echo number_format($total); ?> disponibles</p>
                </div>
            </div>

            <input type="hidden" id="j1-id">
            <div class="juego-seleccionado" id="sel1">
                <div class="juego-sel-nombre" id="sel1-nombre"></div>
                <div class="juego-sel-info" id="sel1-info"></div>
            </div>
        </div>

        <div style="display:flex; justify-content:center;">
            <div class="vs-badge">VS</div>
        </div>

        <!-- JUEGO 2 -->
        <div class="selector-box">
            <div class="selector-label"> Juego 2</div>
            <div class="tabs">
                <button class="tab active" onclick="cambiarTab(2,'top10')"> Top 10</button>
                <button class="tab" onclick="cambiarTab(2,'buscar')"> Buscar</button>
                <button class="tab" onclick="cambiarTab(2,'sorpresa')"> Sorpréndeme</button>
            </div>

            <!-- TOP 10 -->
            <div class="tab-content active" id="tab2-top10">
                <div class="top10-list">
                    <?php foreach($top10_data as $i => $j): ?>
                    <div class="top10-item" id="top2-<?php echo $j['id']; ?>" onclick="seleccionar(2, <?php echo $j['id']; ?>, '<?php echo addslashes($j['name']); ?>', '<?php echo $j['platform']; ?>', '<?php echo $j['year']; ?>')">
                        <span class="top10-pos">#<?php echo $i+1; ?></span>
                        <span class="top10-name"><?php echo htmlspecialchars($j['name']); ?></span>
                        <span class="top10-info"><?php echo $j['platform']; ?> · <?php echo number_format($j['global_sales'],1); ?>M</span>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- BÚSQUEDA -->
            <div class="tab-content" id="tab2-buscar">
                <input type="text" class="search-input" id="search2" placeholder="Escribe el nombre del juego..." autocomplete="off">
                <div class="search-results" id="results2"></div>
            </div>

            <!-- SORPRÉNDEME -->
            <div class="tab-content" id="tab2-sorpresa">
                <div class="sorprendeme-box">
                    <button class="btn-sorpresa" onclick="sorprendeme(2)">¡Elige un juego aleatorio!</button>
                    <p style="color:#CFC4FF; font-size:0.8rem;">Se elegirá un juego al azar de los <?php echo number_format($total); ?> disponibles</p>
                </div>
            </div>

            <input type="hidden" id="j2-id">
            <div class="juego-seleccionado" id="sel2">
                <div class="juego-sel-nombre" id="sel2-nombre"></div>
                <div class="juego-sel-info" id="sel2-info"></div>
            </div>
        </div>
    </div>

    <div style="text-align:center; margin-bottom:40px;">
        <button class="btn btn-primary" onclick="comparar()" style="padding:14px 40px; font-size:1rem;">
            Comparar ahora
        </button>
    </div>

    <!-- RESULTADO -->
    <div class="comparacion-section" id="resultado">
        <div class="veredicto-box">
            <div class="veredicto-titulo">Veredicto basado en ventas globales</div>
            <div class="veredicto-ganador" id="veredicto-nombre"></div>
            <div class="veredicto-texto" id="veredicto-texto"></div>
        </div>

        <h2 class="section-title"> Comparación detallada</h2>
        <div class="tabla-comparacion">
            <div class="tabla-row">
                <div class="tabla-cell tabla-header" id="th-j1"></div>
                <div class="tabla-cell tabla-header centro">Métrica</div>
                <div class="tabla-cell tabla-header" id="th-j2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-plat1"></div>
                <div class="tabla-cell centro">Plataforma</div>
                <div class="tabla-cell" id="td-plat2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-gen1"></div>
                <div class="tabla-cell centro">Género</div>
                <div class="tabla-cell" id="td-gen2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-year1"></div>
                <div class="tabla-cell centro">Año</div>
                <div class="tabla-cell" id="td-year2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-pub1"></div>
                <div class="tabla-cell centro">Publisher</div>
                <div class="tabla-cell" id="td-pub2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-global1"></div>
                <div class="tabla-cell centro">Ventas globales</div>
                <div class="tabla-cell" id="td-global2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-na1"></div>
                <div class="tabla-cell centro">🇺🇸 Norteamérica</div>
                <div class="tabla-cell" id="td-na2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-eu1"></div>
                <div class="tabla-cell centro">🇪🇺 Europa</div>
                <div class="tabla-cell" id="td-eu2"></div>
            </div>
            <div class="tabla-row">
                <div class="tabla-cell" id="td-jp1"></div>
                <div class="tabla-cell centro">🇯🇵 Japón</div>
                <div class="tabla-cell" id="td-jp2"></div>
            </div>
        </div>


        <!-- ANÁLISIS -->
        <div class="card" style="margin-bottom:32px; padding:28px;">
            <h3 style="font-family:'Poppins',sans-serif; font-size:1rem; margin-bottom:16px; color:#CFC4FF;">Análisis GameDex</h3>
            <div id="analisis-texto" style="color:#CFC4FF; line-height:1.75; font-size:0.93rem;"></div>
        </div>

        <div class="charts-comp-grid">
            <div class="card">
                <h3 style="font-size:0.95rem; color:#CFC4FF; margin-bottom:16px;"> Ventas por región</h3>
                <div class="chart-comparacion">
                    <canvas id="chartRegiones"></canvas>
                </div>
            </div>
            <div class="card">
                <h3 style="font-size:0.95rem; color:#CFC4FF; margin-bottom:16px;">Ventas globales</h3>
                <div class="chart-comparacion">
                    <canvas id="chartGlobal"></canvas>
                </div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p><strong>GameDex</strong> · Proyecto escolar · Exploración de videojuegos con PHP y MySQL</p>
    </footer>
</main>

<script>
const totalJuegos = <?php echo $total; ?>;
let chartRegiones = null, chartGlobal = null;

// TABS
function cambiarTab(num, tab) {
    ['top10','buscar','sorpresa'].forEach(t => {
        document.getElementById('tab' + num + '-' + t).classList.remove('active');
    });
    document.getElementById('tab' + num + '-' + tab).classList.add('active');
    document.querySelectorAll('.selector-box')[num-1].querySelectorAll('.tab').forEach(b => b.classList.remove('active'));
    event.target.classList.add('active');
}

// BÚSQUEDA
function buscar(num) {
    const q = document.getElementById('search' + num).value;
    if(q.length < 2) { document.getElementById('results' + num).style.display = 'none'; return; }
    fetch('comparador.php?buscar=' + encodeURIComponent(q))
        .then(r => r.json())
        .then(data => {
            const box = document.getElementById('results' + num);
            if(!data.length) { box.style.display = 'none'; return; }
            box.innerHTML = data.map(j => `
                <div class="search-result-item" onclick="seleccionar(${num}, ${j.id}, '${j.name.replace(/'/g,"\\'")}', '${j.platform}', '${j.year ?? "N/A"}')">
                    <div class="result-name">${j.name}</div>
                    <div class="result-sub">${j.platform} · ${j.year ?? 'N/A'}</div>
                </div>
            `).join('');
            box.style.display = 'block';
        });
}

let timers = {};
['1','2'].forEach(n => {
    document.getElementById('search' + n).addEventListener('input', () => {
        clearTimeout(timers[n]);
        timers[n] = setTimeout(() => buscar(n), 300);
    });
});

// SORPRÉNDEME
function sorprendeme(num) {
    const offset = Math.floor(Math.random() * totalJuegos);
    fetch('comparador.php?buscar=a&offset=' + offset)
        .then(r => r.json())
        .then(data => {
            if(data.length) {
                const j = data[Math.floor(Math.random() * data.length)];
                seleccionar(num, j.id, j.name, j.platform, j.year ?? 'N/A');
            }
        });
}

// SELECCIONAR
function seleccionar(num, id, nombre, plat, year) {
    document.getElementById('j' + num + '-id').value = id;
    document.getElementById('sel' + num + '-nombre').textContent = nombre;
    document.getElementById('sel' + num + '-info').textContent = plat + ' · ' + (year ?? 'N/A');
    document.getElementById('sel' + num).classList.add('visible');

    // Marcar en top10
    document.querySelectorAll('[id^="top' + num + '-"]').forEach(el => el.classList.remove('seleccionado'));
    const topEl = document.getElementById('top' + num + '-' + id);
    if(topEl) topEl.classList.add('seleccionado');

    document.getElementById('results' + num).style.display = 'none';
}

// COMPARAR
function comparar() {
    const id1 = document.getElementById('j1-id').value;
    const id2 = document.getElementById('j2-id').value;
    if(!id1 || !id2) { alert('Selecciona dos juegos para comparar'); return; }
    fetch('api_comparador.php?j1=' + id1 + '&j2=' + id2)
        .then(r => r.json())
        .then(data => mostrarComparacion(data));
}

function mostrarComparacion(data) {
    const j1 = data.j1, j2 = data.j2;
    document.getElementById('resultado').classList.add('visible');
    document.getElementById('resultado').scrollIntoView({ behavior: 'smooth' });

    const ganador = j1.global_sales >= j2.global_sales ? j1 : j2;
    const perdedor = j1.global_sales >= j2.global_sales ? j2 : j1;
    const diff = Math.abs(j1.global_sales - j2.global_sales).toFixed(2);
    document.getElementById('veredicto-nombre').textContent = '🏆 ' + ganador.name;
    document.getElementById('veredicto-texto').innerHTML = `<strong>${ganador.name}</strong> supera a <strong>${perdedor.name}</strong> por <strong>${diff}M</strong> en ventas globales. ${ganador.global_sales >= perdedor.global_sales * 2 ? 'Una diferencia aplastante.' : 'Una diferencia notable.'}`;

    document.getElementById('th-j1').textContent = j1.name;
    document.getElementById('th-j2').textContent = j2.name;

    const campos = [
        ['plat','platform'],['gen','genre'],['year','year'],
        ['pub','publisher'],['global','global_sales'],
        ['na','na_sales'],['eu','eu_sales'],['jp','jp_sales']
    ];
    campos.forEach(([key, campo]) => {
        const v1 = j1[campo], v2 = j2[campo];
        const esNum = typeof v1 === 'number';
        document.getElementById('td-' + key + '1').textContent = esNum ? v1 + 'M' : (v1 ?? 'N/A');
        document.getElementById('td-' + key + '2').textContent = esNum ? v2 + 'M' : (v2 ?? 'N/A');
        document.getElementById('td-' + key + '1').classList.remove('ganador');
        document.getElementById('td-' + key + '2').classList.remove('ganador');
        if(esNum && v1 >= v2) document.getElementById('td-' + key + '1').classList.add('ganador');
        if(esNum && v2 > v1) document.getElementById('td-' + key + '2').classList.add('ganador');
    });
    
    // Análisis automático
    const regGanJ1 = Math.max(j1.na_sales, j1.eu_sales, j1.jp_sales, j1.other_sales);
    const regGanJ2 = Math.max(j2.na_sales, j2.eu_sales, j2.jp_sales, j2.other_sales);
    const regNombres = { na_sales: 'Norteamérica', eu_sales: 'Europa', jp_sales: 'Japón', other_sales: 'Resto del mundo' };
    const regJ1 = Object.keys({na_sales:j1.na_sales, eu_sales:j1.eu_sales, jp_sales:j1.jp_sales, other_sales:j1.other_sales}).reduce((a,b) => j1[a]>j1[b]?a:b);
    const regJ2 = Object.keys({na_sales:j2.na_sales, eu_sales:j2.eu_sales, jp_sales:j2.jp_sales, other_sales:j2.other_sales}).reduce((a,b) => j2[a]>j2[b]?a:b);

    const mismoGen = j1.genre === j2.genre;
    const antiguedad = Math.abs((j1.year || 0) - (j2.year || 0));
    const masAntiguo = (j1.year || 9999) < (j2.year || 9999) ? j1 : j2;
    const masNuevo = (j1.year || 0) > (j2.year || 0) ? j1 : j2;

    let analisis = `Después de analizar ambos títulos, <strong>GameDex recomienda ${ganador.name}</strong> como el juego más destacado de esta comparación. `;
    analisis += `Con <strong>${ganador.global_sales}M</strong> en ventas globales frente a <strong>${perdedor.global_sales}M</strong> de ${perdedor.name}, la diferencia es de <strong>${diff}M</strong>. `;

    if(mismoGen) {
        analisis += `Ambos pertenecen al género <strong>${j1.genre}</strong>, lo que los hace competidores directos en el mismo mercado. `;
    } else {
        analisis += `Aunque pertenecen a géneros distintos (<strong>${j1.genre}</strong> vs <strong>${j2.genre}</strong>), sus ventas permiten una comparación objetiva. `;
    }

    analisis += `<strong>${j1.name}</strong> dominó principalmente en <strong>${regNombres[regJ1]}</strong>, mientras que <strong>${j2.name}</strong> tuvo mayor fuerza en <strong>${regNombres[regJ2]}</strong>. `;

    if(antiguedad > 0) {
        analisis += `Considerando que <strong>${masAntiguo.name}</strong> es ${antiguedad} año${antiguedad>1?'s':''} más antiguo, `;
        if(masAntiguo.name === ganador.name) {
            analisis += `su liderazgo en ventas es aún más impresionante dado el tiempo que lleva en el mercado.`;
        } else {
            analisis += `<strong>${masNuevo.name}</strong> logró superar en ventas a un título con más trayectoria, lo cual es un logro significativo.`;
        }
    }

    document.getElementById('analisis-texto').innerHTML = analisis;


    if(chartRegiones) chartRegiones.destroy();
    chartRegiones = new Chart(document.getElementById('chartRegiones'), {
        type: 'bar',
        data: {
            labels: ['🇺🇸 NA', '🇪🇺 EU', '🇯🇵 JP', '🌍 Otros'],
            datasets: [
                { label: j1.name, data: [j1.na_sales, j1.eu_sales, j1.jp_sales, j1.other_sales], backgroundColor: '#f3ff6b', borderRadius: 6 },
                { label: j2.name, data: [j2.na_sales, j2.eu_sales, j2.jp_sales, j2.other_sales], backgroundColor: '#cd4ea5', borderRadius: 6 }
            ]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { labels: { color: '#CFC4FF', font:{size:10} } } },
            scales: {
                x: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF11' } },
                y: { ticks: { color: '#CFC4FF' }, grid: { color: '#6D3BFF22' } }
            }
        }
    });

    if(chartGlobal) chartGlobal.destroy();
    chartGlobal = new Chart(document.getElementById('chartGlobal'), {
        type: 'doughnut',
        data: {
            labels: [j1.name, j2.name],
            datasets: [{ data: [j1.global_sales, j2.global_sales], backgroundColor: ['#f3ff6b', '#cd4ea5'], borderWidth: 0 }]
        },
        options: {
            responsive: true, maintainAspectRatio: false,
            plugins: { legend: { position: 'bottom', labels: { color: '#CFC4FF', font:{size:10} } } }
        }
    });
}
</script>

</body>
</html>