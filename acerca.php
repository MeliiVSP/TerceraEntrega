<?php $page = 'acerca'; ?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>GameDex | Acerca de</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600;700&family=Inter:wght@400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="css/style.css">
    <style>
        .acerca-hero {
            background: linear-gradient(135deg, #1E1247, #2a1660);
            border-radius: 20px;
            padding: 48px;
            margin-bottom: 32px;
            border: 1px solid #6D3BFF33;
            display: flex;
            align-items: center;
            gap: 40px;
        }
        .acerca-hero img { width: 140px; border-radius: 16px; }
        .acerca-hero-text h1 {
            font-family: 'Poppins', sans-serif;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 8px;
        }
        .acerca-hero-text h1 span { color: #8F6FFF; }
        .acerca-hero-text p { color: #CFC4FF; font-size: 1rem; line-height: 1.65; max-width: 600px; }

        .info-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 24px;
            margin-bottom: 32px;
        }
        .info-card {
            background: #1E1247;
            border-radius: 16px;
            padding: 28px;
            border: 1px solid #6D3BFF22;
        }
        .info-card-icon { font-size: 2rem; margin-bottom: 12px; }
        .info-card-title {
            font-family: 'Poppins', sans-serif;
            font-size: 1.1rem;
            font-weight: 700;
            margin-bottom: 10px;
            color: #8F6FFF;
        }
        .info-card-text { color: #CFC4FF; line-height: 1.7; font-size: 0.93rem; }

        .datos-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 16px;
            margin-bottom: 32px;
        }
        .dato-card {
            background: #1E1247;
            border-radius: 14px;
            padding: 20px;
            text-align: center;
            border: 1px solid #6D3BFF22;
        }
        .dato-num {
            font-family: 'Poppins', sans-serif;
            font-size: 1.6rem;
            font-weight: 700;
            color: #8F6FFF;
            margin-bottom: 4px;
        }
        .dato-label { color: #CFC4FF; font-size: 0.8rem; }

        .tech-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 12px;
            margin-top: 16px;
        }
        .tech-badge {
            background: #120826;
            border: 1px solid #6D3BFF44;
            border-radius: 20px;
            padding: 8px 18px;
            font-size: 0.85rem;
            color: #CFC4FF;
            display: flex;
            align-items: center;
            gap: 6px;
        }

        .equipo-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 32px;
        }
        .equipo-card {
            background: #1E1247;
            border-radius: 16px;
            padding: 28px;
            border: 1px solid #6D3BFF22;
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .equipo-avatar {
            width: 56px; height: 56px;
            border-radius: 50%;
            background: linear-gradient(135deg, #6D3BFF, #8F6FFF);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.4rem;
            font-weight: 700;
            font-family: 'Poppins', sans-serif;
            color: white;
            flex-shrink: 0;
        }
        .equipo-nombre {
            font-family: 'Poppins', sans-serif;
            font-weight: 700;
            font-size: 1rem;
            margin-bottom: 4px;
        }
        .equipo-rol { color: #8F6FFF; font-size: 0.82rem; }
        .equipo-escuela { color: #CFC4FF; font-size: 0.8rem; margin-top: 4px; }

        .fuente-card {
            background: #1E1247;
            border-radius: 16px;
            padding: 28px;
            border: 1px solid #6D3BFF22;
            margin-bottom: 32px;
        }
        .fuente-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid #6D3BFF11;
        }
        .fuente-row:last-child { border-bottom: none; }
        .fuente-key { color: #CFC4FF; font-size: 0.88rem; }
        .fuente-val { color: #fff; font-weight: 600; font-size: 0.88rem; }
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
        <a href="comparador.php">Comparador</a>
        <a href="acerca.php" class="active">Acerca de</a>
    </nav>
</aside>

<main class="main-content">
    <header class="topbar">
        <div class="topbar-title">Acerca de GameDex</div>
    </header>

    <!-- HERO -->
    <div class="acerca-hero">
        <img src="img/logo.png" alt="GameDex Logo">
        <div class="acerca-hero-text">
            <h1>Game<span>Dex</span></h1>
            <p>Una plataforma interactiva de análisis histórico de videojuegos, construida con datos reales de más de 16,000 títulos. Explora rankings, tendencias, regiones y compara tus juegos favoritos.</p>
            <div style="margin-top:16px;">
                <span style="background:#6D3BFF; color:#fff; padding:6px 16px; border-radius:20px; font-size:0.82rem; font-weight:600;">Semestre 2026-2</span>
                <span style="background:#2a1660; color:#CFC4FF; padding:6px 16px; border-radius:20px; font-size:0.82rem; margin-left:8px;">ESCOM · IPN</span>
            </div>
        </div>
    </div>

    <!-- MISIÓN Y VISIÓN -->
    <div class="info-grid">
        <div class="info-card">
            <div class="info-card-title">Misión</div>
            <div class="info-card-text">Facilitar el acceso a información histórica de la industria del videojuego mediante una interfaz moderna, visual e interactiva, permitiendo a cualquier usuario explorar datos reales de ventas globales de forma clara e intuitiva.</div>
        </div>
        <div class="info-card">
            <div class="info-card-title">Visión</div>
            <div class="info-card-text">Convertirse en una plataforma de referencia para el análisis del mercado de videojuegos, donde estudiantes, investigadores y entusiastas puedan descubrir patrones, tendencias y datos curiosos de la historia del gaming mundial.</div>
        </div>
    </div>

    <!-- DATOS DE LA FUENTE -->
    <h2 class="section-title">Fuente de datos</h2>
    <div class="fuente-card">
        <div class="fuente-row">
            <span class="fuente-key">Nombre del dataset</span>
            <span class="fuente-val">Video Game Sales (vgsales.csv)</span>
        </div>
        <div class="fuente-row">
            <span class="fuente-key">Organización</span>
            <span class="fuente-val">Kaggle — Gregory Smith</span>
        </div>
        <div class="fuente-row">
            <span class="fuente-key">Volumen</span>
            <span class="fuente-val">16,598 registros</span>
        </div>
        <div class="fuente-row">
            <span class="fuente-key">Periodo cubierto</span>
            <span class="fuente-val">1980 — 2016</span>
        </div>
        <div class="fuente-row">
            <span class="fuente-key">Tipo de datos</span>
            <span class="fuente-val">CSV estructurado — datos numéricos y categóricos</span>
        </div>
        <div class="fuente-row">
            <span class="fuente-key">Campos incluidos</span>
            <span class="fuente-val">Rank, Name, Platform, Year, Genre, Publisher, NA_Sales, EU_Sales, JP_Sales, Other_Sales, Global_Sales</span>
        </div>
        <div class="fuente-row">
            <span class="fuente-key">Almacenamiento</span>
            <span class="fuente-val">Base de datos MySQL (MariaDB) — tabla videojuegos</span>
        </div>
    </div>

    <!-- ESTADÍSTICAS -->
    <h2 class="section-title">El proyecto en números</h2>
    <div class="datos-grid">
        <div class="dato-card">
            <div class="dato-num">16,598</div>
            <div class="dato-label">Juegos registrados</div>
        </div>
        <div class="dato-card">
            <div class="dato-num">7</div>
            <div class="dato-label">Páginas del sistema</div>
        </div>
        <div class="dato-card">
            <div class="dato-num">36</div>
            <div class="dato-label">Años de historia gaming</div>
        </div>
        <div class="dato-card">
            <div class="dato-num">4</div>
            <div class="dato-label">Regiones del mundo</div>
        </div>
    </div>

    <!-- TECNOLOGÍAS -->
    <h2 class="section-title">Tecnologías utilizadas</h2>
    <div class="info-card" style="margin-bottom:32px;">
        <div class="tech-grid">
            <div class="tech-badge">🌐 HTML5</div>
            <div class="tech-badge">🎨 CSS3</div>
            <div class="tech-badge">⚡ JavaScript</div>
            <div class="tech-badge">🐘 PHP 8</div>
            <div class="tech-badge">🗄️ MySQL / MariaDB</div>
            <div class="tech-badge">📊 Chart.js</div>
            <div class="tech-badge">🐧 Debian Linux</div>
            <div class="tech-badge">🌍 Apache</div>
            <div class="tech-badge">💻 VS Code SSH</div>
        </div>
    </div>

    <!-- EQUIPO -->
    <h2 class="section-title">Equipo de desarrollo</h2>
    <div class="equipo-grid">
        <div class="equipo-card">
            <div class="equipo-avatar">MV</div>
            <div>
                <div class="equipo-nombre">Melina Valeria Sojo Ponce</div>
                <div class="equipo-rol">Desarrolladora· Diseño UI/UX</div>
                <div class="equipo-escuela">Escuela Superior de Cómputo · IPN</div>
            </div>
        </div>
        <div class="equipo-card">
            <div class="equipo-avatar">HA</div>
            <div>
                <div class="equipo-nombre">Hugo Adrian Torres Alvarez</div>
                <div class="equipo-rol">Desarrollador· Base de datos</div>
                <div class="equipo-escuela">Escuela Superior de Cómputo · IPN</div>
            </div>
        </div>
    </div>

    <footer class="footer">
        <p><strong>GameDex</strong> · Proyecto escolar · Escuela Superior de Cómputo · IPN · Semestre 2026-2</p>
    </footer>
</main>

</body>
</html>