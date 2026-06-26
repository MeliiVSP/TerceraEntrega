<?php
require_once 'config/conexion.php';
$page = 'juegos';

// Filtros
$nombre = isset($_GET['nombre']) ? trim($_GET['nombre']) : '';
$genero = isset($_GET['genero']) ? trim($_GET['genero']) : '';
$plataforma = isset($_GET['plataforma']) ? trim($_GET['plataforma']) : '';
$anio = isset($_GET['anio']) ? trim($_GET['anio']) : '';

// Construir query con filtros
$where = "WHERE 1=1";
if ($nombre)    $where .= " AND name LIKE '%" . $conn->real_escape_string(trim($nombre)) . "%'";
if ($genero)    $where .= " AND TRIM(genre) = '" . $conn->real_escape_string(trim($genero)) . "'";
if ($plataforma) $where .= " AND TRIM(platform) = '" . $conn->real_escape_string(trim($plataforma)) . "'";
if ($anio && is_numeric($anio)) $where .= " AND CAST(year AS SIGNED) = " . intval($anio);

// Paginación
$por_pagina = 24;
$pagina = isset($_GET['pagina']) ? max(1, intval($_GET['pagina'])) : 1;
$offset = ($pagina - 1) * $por_pagina;

$total_res = $conn->query("SELECT COUNT(*) as total FROM videojuegos $where");
$total_juegos = $total_res->fetch_assoc()['total'];
$total_paginas = ceil($total_juegos / $por_pagina);

$juegos = $conn->query("SELECT * FROM videojuegos $where ORDER BY global_sales DESC LIMIT $por_pagina OFFSET $offset");

// Opciones para filtros
$generos = $conn->query("SELECT DISTINCT genre FROM videojuegos WHERE genre != '' ORDER BY genre");
$plataformas = $conn->query("SELECT DISTINCT platform FROM videojuegos WHERE platform != '' ORDER BY platform");
$anios = $conn->query("SELECT DISTINCT year FROM videojuegos WHERE year IS NOT NULL AND year != 'N/A' ORDER BY CAST(year AS SIGNED) DESC");?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex | Juegos</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .game-card {
            min-height: 200px;
            cursor: pointer;
        }
        .game-card:hover {
            transform: translateY(-6px);
            border-color: #6D3BFF;
        }
        .games-grid {
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
        }

        /* MODAL */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.75);
            z-index: 1000;
            align-items: center;
            justify-content: center;
            backdrop-filter: blur(4px);
        }
        .modal-overlay.active { display: flex; }
        .modal-box {
            background: #1E1247;
            border-radius: 20px;
            padding: 36px;
            max-width: 580px;
            width: 92%;
            border: 1px solid #6D3BFF55;
            position: relative;
            animation: modalIn 0.25s ease;
        }
        @keyframes modalIn {
            from { opacity: 0; transform: translateY(24px); }
            to   { opacity: 1; transform: translateY(0); }
        }
        .modal-close {
            position: absolute;
            top: 14px; right: 14px;
            background: #6D3BFF;
            border: none;
            color: #fff;
            width: 32px; height: 32px;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            line-height: 1;
        }
        .modal-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.5rem;
            font-weight: 700;
            margin-bottom: 10px;
        }
        .modal-badges {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
            margin-bottom: 20px;
        }
        .badge-secondary {
            background: #2a1660;
            color: #CFC4FF;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 0.78rem;
        }
        .modal-descripcion {
            color: #CFC4FF;
            line-height: 1.75;
            font-size: 0.95rem;
            margin-bottom: 24px;
            min-height: 80px;
        }
        .modal-stats {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
            padding-top: 20px;
            border-top: 1px solid #6D3BFF22;
        }
        .modal-stat { text-align: center; }
        .modal-stat-num {
            font-family: 'Poppins', sans-serif;
            font-size: 1.2rem;
            font-weight: 700;
            color: #8F6FFF;
            display: block;
        }
        .modal-stat-label {
            color: #CFC4FF;
            font-size: 0.78rem;
        }
        .modal-loading {
            text-align: center;
            color: #8F6FFF;
            padding: 48px 0;
            font-size: 1rem;
            animation: pulse 1.2s infinite;
        }
        @keyframes pulse {
            0%, 100% { opacity: 1; }
            50% { opacity: 0.4; }
        }
    </style>
</head>
<body>

<aside class="sidebar">
    <div class="sidebar-logo">
        <img src="img/logo.png" alt="GameDex" style="width:120px; border-radius:12px;">
    </div>
    <nav>
        <a href="index.php"> Inicio</a>
        <a href="juegos.php" class="active">Juegos</a>
        <a href="ranking.php">Rankings</a>
        <a href="tendencias.php"> Tendencias</a>
        <a href="mapa.php">Regiones</a>
        <a href="comparador.php">Comparador</a>
        <a href="acerca.php">Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">Explorar Juegos</div>
        <span class="text-muted"><?php echo number_format($total_juegos); ?> resultados</span>
    </header>

    <!-- FILTROS -->
    <form method="GET" class="filtros-form">
        <div class="filtros-grid">
            <div class="filtro-group">
                <label> Nombre</label>
                <input type="text" name="nombre" placeholder="Buscar juego..." value="<?php echo htmlspecialchars($nombre); ?>">
            </div>
            <div class="filtro-group">
                <label>Género</label>
                <select name="genero">
                    <option value="">Todos</option>
                    <?php while($g = $generos->fetch_assoc()): ?>
                    <option value="<?php echo $g['genre']; ?>" <?php echo $genero == $g['genre'] ? 'selected' : ''; ?>>
                        <?php echo $g['genre']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filtro-group">
                <label> Plataforma</label>
                <select name="plataforma">
                    <option value="">Todas</option>
                    <?php while($p = $plataformas->fetch_assoc()): ?>
                    <option value="<?php echo $p['platform']; ?>" <?php echo $plataforma == $p['platform'] ? 'selected' : ''; ?>>
                        <?php echo $p['platform']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
            <div class="filtro-group">
                <label>Año</label>
                <select name="anio">
                    <option value="">Todos</option>
                    <?php while($a = $anios->fetch_assoc()): ?>
                    <option value="<?php echo $a['year']; ?>" <?php echo $anio == $a['year'] ? 'selected' : ''; ?>>
                        <?php echo $a['year']; ?>
                    </option>
                    <?php endwhile; ?>
                </select>
            </div>
        </div>
        <div style="display:flex; gap:12px; margin-top:16px;">
            <button type="submit" class="btn btn-primary">Buscar</button>
            <a href="juegos.php" class="btn btn-ghost">Limpiar filtros</a>
        </div>
    </form>

    <!-- GRID DE JUEGOS -->
    <div class="games-grid" style="margin-top:32px;">
        <?php if($juegos->num_rows === 0): ?>
        <div style="grid-column:1/-1; text-align:center; padding:60px; color:#CFC4FF;">
            No se encontraron juegos con esos filtros.
        </div>
        <?php else: ?>
        <?php while($j = $juegos->fetch_assoc()):
            $nombre_js = addslashes(htmlspecialchars($j['name'], ENT_QUOTES));
            $plat_js   = addslashes($j['platform']);
            $gen_js    = addslashes($j['genre']);
            $anio_js   = $j['year'] ?? 'N/A';
            $pub_js    = addslashes(htmlspecialchars($j['publisher'], ENT_QUOTES));
            $ventas_js = number_format($j['global_sales'], 2);
        ?>
        <div class="game-card" onclick="abrirModal('<?php echo $nombre_js; ?>','<?php echo $plat_js; ?>','<?php echo $gen_js; ?>','<?php echo $anio_js; ?>','<?php echo $pub_js; ?>','<?php echo $ventas_js; ?>')">
            <div class="game-header">
                <strong style="font-size:1rem;"><?php echo htmlspecialchars($j['name']); ?></strong>
                <span class="badge"><?php echo htmlspecialchars($j['platform']); ?></span>
            </div>
            <p class="text-muted" style="margin:10px 0 4px;"><?php echo htmlspecialchars($j['genre']); ?></p>
            <p class="text-muted"><?php echo $j['year'] ?? 'N/A'; ?></p>
            <p class="text-muted"><?php echo htmlspecialchars($j['publisher']); ?></p>
            <div style="margin-top:14px; padding-top:14px; border-top:1px solid #6D3BFF22;">
                <span style="color:#8F6FFF; font-weight:700; font-size:1.1rem;"><?php echo number_format($j['global_sales'], 2); ?>M</span>
                <span class="text-muted"> ventas globales</span>
            </div>
        </div>
        <?php endwhile; ?>
        <?php endif; ?>
    </div>

    <!-- PAGINACIÓN -->
    <?php if($total_paginas > 1): ?>
    <div class="paginacion">
        <?php $params = $_GET;
        if($pagina > 1): $params['pagina'] = $pagina - 1; ?>
        <a href="?<?php echo http_build_query($params); ?>" class="btn btn-ghost">← Anterior</a>
        <?php endif; ?>
        <span class="text-muted">Página <?php echo $pagina; ?> de <?php echo $total_paginas; ?></span>
        <?php if($pagina < $total_paginas): $params['pagina'] = $pagina + 1; ?>
        <a href="?<?php echo http_build_query($params); ?>" class="btn btn-ghost">Siguiente →</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <footer class="footer">
        <p><strong>GameDex</strong> · MVSP & HATA · 250626 ·</p>
    </footer>
</main>

<!-- MODAL -->
<div id="modal-overlay" class="modal-overlay" onclick="cerrarModal()">
    <div class="modal-box" onclick="event.stopPropagation()">
        <button class="modal-close" onclick="cerrarModal()">✕</button>
        <div id="modal-content">
            <div class="modal-loading">✨ Generando descripción...</div>
        </div>
    </div>
</div>

<script>
function abrirModal(nombre, plataforma, genero, anio, publisher, ventas) {
    document.getElementById('modal-overlay').classList.add('active');
    document.getElementById('modal-content').innerHTML = '<div class="modal-loading">✨ Generando descripción...</div>';

    fetch('api_descripcion.php?nombre=' + encodeURIComponent(nombre)
        + '&genero='     + encodeURIComponent(genero)
        + '&plataforma=' + encodeURIComponent(plataforma)
        + '&anio='       + encodeURIComponent(anio)
        + '&publisher='  + encodeURIComponent(publisher)
        + '&ventas='     + encodeURIComponent(ventas))
    .then(r => r.json())
    .then(data => {
        document.getElementById('modal-content').innerHTML = `
            <h2 class="modal-title">${nombre}</h2>
            <div class="modal-badges">
                <span class="badge">${plataforma}</span>
                <span class="badge-secondary"> ${genero}</span>
                <span class="badge-secondary"> ${anio}</span>
                <span class="badge-secondary"> ${publisher}</span>
            </div>
            <p class="modal-descripcion">${data.descripcion}</p>
            <div class="modal-stats">
                <div class="modal-stat">
                    <span class="modal-stat-num">${ventas}M</span>
                    <span class="modal-stat-label">Ventas globales</span>
                </div>
                <div class="modal-stat">
                    <span class="modal-stat-num">${anio}</span>
                    <span class="modal-stat-label">Año de lanzamiento</span>
                </div>
                <div class="modal-stat">
                    <span class="modal-stat-num" style="font-size:0.85rem;">${publisher}</span>
                    <span class="modal-stat-label">Publisher</span>
                </div>
            </div>
        `;
    })
    .catch(() => {
        document.getElementById('modal-content').innerHTML = `
            <h2 class="modal-title">${nombre}</h2>
            <p class="modal-descripcion">No se pudo cargar la descripción en este momento.</p>
        `;
    });
}

function cerrarModal() {
    document.getElementById('modal-overlay').classList.remove('active');
}

document.addEventListener('keydown', e => {
    if(e.key === 'Escape') cerrarModal();
});
</script>

</body>
</html>