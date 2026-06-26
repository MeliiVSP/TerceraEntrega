<?php
require_once 'config/conexion.php';

$total = $conn->query("SELECT COUNT(*) as total FROM videojuegos")->fetch_assoc()['total'];
$publishers = $conn->query("SELECT COUNT(DISTINCT publisher) as total FROM videojuegos")->fetch_assoc()['total'];
$plataformas = $conn->query("SELECT COUNT(DISTINCT platform) as total FROM videojuegos")->fetch_assoc()['total'];
$generos = $conn->query("SELECT COUNT(DISTINCT genre) as total FROM videojuegos")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
</head>
<body>

<aside class="sidebar">
        <div class="sidebar-logo">
            <img src="img/logo.png" alt="GameDex" style="width:140px; margin-bottom:8px;">
        </div>    
        <nav>
        <a href="index.php" class="active">Inicio</a>
        <a href="juegos.php">Juegos</a>
        <a href="ranking.php"> Rankings</a>
        <a href="tendencias.php">Tendencias</a>
        <a href="mapa.php"> Regiones</a>
        <a href="comparador.php">Comparador</a>
        <a href="acerca.php"> Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">GameDex</div>
        <a href="juegos.php" class="btn btn-primary">Explorar Juegos →</a>
    </header>

    <section class="hero-section">
        <div class="hero-tag">Exploración histórica · Industria del gaming</div>
        <h1 class="hero-h1">Explora la historia de los videojuegos<br>a través de <span>datos, rankings y tendencias</span></h1>
        <p class="hero-sub">Analizamos <strong><?php echo number_format($total); ?></strong> registros históricos para mostrar cómo han evolucionado los videojuegos por género, plataforma, región y año.</p>
        <div class="hero-btns">
            <a href="mapa.php" class="btn btn-ghost">Ver Regiones</a>
            <a href="ranking.php" class="btn btn-ghost">Ver Rankings</a>
        </div>
    </section>

    <div class="kpi-grid">
        <div class="card kpi-card">
            <div class="kpi-num"><?php echo number_format($total); ?></div>
            <div class="kpi-label">Juegos registrados</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-num"><?php echo number_format($publishers); ?></div>
            <div class="kpi-label">Publishers</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-num"><?php echo number_format($plataformas); ?></div>
            <div class="kpi-label">Plataformas</div>
        </div>
        <div class="card kpi-card">
            <div class="kpi-num"><?php echo number_format($generos); ?></div>
            <div class="kpi-label">Géneros</div>
        </div>
    </div>

    <h2 class="section-title">Top 5 Juegos más vendidos</h2>
    <div class="games-grid">
        <?php
        $top = $conn->query("SELECT name, platform, global_sales, genre FROM videojuegos ORDER BY global_sales DESC LIMIT 5");
        while($j = $top->fetch_assoc()):
        ?>
        <div class="game-card">
            <div class="game-header">
                <strong><?php echo htmlspecialchars($j['name']); ?></strong>
                <span class="badge"><?php echo htmlspecialchars($j['platform']); ?></span>
            </div>
            <p class="text-muted"><?php echo htmlspecialchars($j['genre']); ?></p>
            <div class="kpi-num" style="font-size:1.3rem"><?php echo number_format($j['global_sales'], 2); ?>M</div>
            <div class="kpi-label">ventas globales</div>
        </div>
        <?php endwhile; ?>
    </div>

    <footer class="footer">
        <p><strong>GameDex</strong>· MVSP & HATA · 250626 ·</p>
    </footer>
</main>

</body>
<!-- MODAL -->
<div id="modal-overlay" class="modal-overlay" onclick="cerrarModal()">
    <div class="modal-box" onclick="event.stopPropagation()">
        <button class="modal-close" onclick="cerrarModal()">✕</button>
        <div id="modal-content" class="modal-content">
            <div class="modal-loading">Cargando...</div>
        </div>
    </div>
</div>

<script>
function abrirModal(nombre, plataforma, genero, anio, publisher, ventas) {
    document.getElementById('modal-overlay').classList.add('active');
    document.getElementById('modal-content').innerHTML = `
        <div class="modal-loading">✨ Generando descripción...</div>
    `;

    fetch('api_descripcion.php?nombre=' + encodeURIComponent(nombre) + '&genero=' + encodeURIComponent(genero) + '&plataforma=' + encodeURIComponent(plataforma) + '&anio=' + encodeURIComponent(anio) + '&publisher=' + encodeURIComponent(publisher) + '&ventas=' + encodeURIComponent(ventas))
        .then(r => r.json())
        .then(data => {
            document.getElementById('modal-content').innerHTML = `
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title">${nombre}</h2>
                        <div style="display:flex; gap:8px; margin-top:8px; flex-wrap:wrap;">
                            <span class="badge">${plataforma}</span>
                            <span class="badge" style="background:#2a1660;">${genero}</span>
                            <span class="badge" style="background:#2a1660;">📅 ${anio}</span>
                        </div>
                    </div>
                </div>
                <div class="modal-descripcion">${data.descripcion}</div>
                <div class="modal-stats">
                    <div class="modal-stat">
                        <span class="modal-stat-num">${ventas}M</span>
                        <span class="modal-stat-label">Ventas globales</span>
                    </div>
                    <div class="modal-stat">
                        <span class="modal-stat-num">${anio}</span>
                        <span class="modal-stat-label">Año</span>
                    </div>
                    <div class="modal-stat">
                        <span class="modal-stat-num" style="font-size:0.9rem;">${publisher}</span>
                        <span class="modal-stat-label">Publisher</span>
                    </div>
                </div>
            `;
        })
        .catch(() => {
            document.getElementById('modal-content').innerHTML = `
                <h2 class="modal-title">${nombre}</h2>
                <p class="text-muted" style="margin-top:16px;">No se pudo cargar la descripción.</p>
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
</html>