<?php
require_once "../conexion.php";
$sql = "SELECT resultados.*, usuarios.nombre, cursos.titulo
        FROM resultados
        JOIN usuarios ON resultados.usuario_id = usuarios.id_usuario
        JOIN cursos ON resultados.curso_id = cursos.id_curso
        ORDER BY resultados.fecha DESC";
$result = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Resultados | RiAlto</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { 
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
            background: #fff;
            color: #000;
            padding: 0;
        }
        .header { 
            border-bottom: 3px solid #000;
            padding: 40px 60px;
        }
        .header-content {
            max-width: 1400px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .logo h1 {
            font-size: 48px;
            font-weight: 900;
            letter-spacing: -2px;
            margin-bottom: 5px;
        }
        .logo p {
            font-size: 11px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .back-btn {
            color: #000;
            text-decoration: none;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 2px;
            transition: all 0.3s;
        }
        .back-btn:hover { color: #666; }
        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 60px 60px;
        }
        .title-section {
            margin-bottom: 60px;
        }
        .title-header h2 {
            font-size: 64px;
            font-weight: 900;
            letter-spacing: -3px;
            line-height: 1;
            margin-bottom: 10px;
        }
        .title-header p {
            font-size: 13px;
            color: #666;
        }
        .filters-section {
            margin-bottom: 40px;
        }
        .search-box {
            position: relative;
            margin-bottom: 20px;
        }
        .search-box input {
            width: 100%;
            padding: 20px 30px;
            border: 3px solid #000;
            font-size: 14px;
            outline: none;
            transition: all 0.3s;
        }
        .search-box input:focus { border-color: #666; }
        .search-box i {
            position: absolute;
            right: 30px;
            top: 50%;
            transform: translateY(-50%);
            color: #999;
        }
        .filter-buttons {
            display: flex;
            gap: 10px;
        }
        .filter-btn {
            padding: 15px 30px;
            border: 2px solid #000;
            background: #fff;
            color: #000;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 2px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-btn:hover {
            background: #f0f0f0;
        }
        .filter-btn.active {
            background: #000;
            color: #fff;
        }
        .table-container {
            border: 3px solid #000;
        }
        .table-header {
            background: #000;
            color: #fff;
            padding: 20px 40px;
        }
        .table-header h3 {
            font-size: 11px;
            text-transform: uppercase;
            letter-spacing: 3px;
            font-weight: 700;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            background: #fff;
        }
        thead tr {
            border-bottom: 3px solid #000;
        }
        thead th {
            padding: 25px 40px;
            text-align: left;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            color: #666;
        }
        tbody tr {
            border-bottom: 1px solid #e0e0e0;
            transition: all 0.2s;
        }
        tbody tr:nth-child(even) { background: #fafafa; }
        tbody tr:hover { background: #f0f0f0; }
        tbody td {
            padding: 30px 40px;
            font-size: 14px;
        }
        .employee-name {
            font-weight: 700;
            letter-spacing: -0.5px;
        }
        .course-name {
            color: #666;
        }
        .score-container {
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .score-text {
            font-size: 20px;
            font-weight: 900;
            min-width: 50px;
        }
        .progress-bar-container {
            flex: 1;
            max-width: 150px;
            height: 8px;
            background: #e0e0e0;
            position: relative;
            overflow: hidden;
        }
        .progress-bar-fill {
            height: 100%;
            background: #000;
            transition: width 0.3s;
        }
        .status-badge {
            padding: 8px 24px;
            font-size: 10px;
            font-weight: 900;
            text-transform: uppercase;
            letter-spacing: 2px;
            display: inline-block;
        }
        .status-badge.aprobado {
            background: #000;
            color: #fff;
        }
        .status-badge.reprobado {
            background: #fff;
            color: #000;
            border: 2px solid #000;
        }
        .date-text {
            color: #999;
            font-size: 13px;
        }
        .no-results {
            padding: 80px 40px;
            text-align: center;
            color: #ccc;
            font-size: 13px;
            text-transform: uppercase;
            letter-spacing: 2px;
        }
        .table-footer {
            background: #fafafa;
            padding: 20px 40px;
            border-top: 3px solid #000;
            text-align: center;
        }
        .table-footer p {
            font-size: 11px;
            color: #999;
        }
    </style>
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="header-content">
        <div class="logo">
            <h1>RiAlto</h1>
            <p>Sistema de Gestión</p>
        </div>
        <a href="panel.php" class="back-btn">
            <i class="fas fa-arrow-left"></i> Panel Principal
        </a>
    </div>
</header>

<!-- Contenido Principal -->
<main class="container">
    <!-- Título -->
    <div class="title-section">
        <div class="title-header">
            <h2>Resultados de Capacitación</h2>
            <p>Monitoree el desempeño y progreso de los empleados</p>
        </div>
    </div>

    <!-- Filtros y Búsqueda -->
    <div class="filters-section">
        <div class="search-box">
            <input type="text" id="filtroTabla" placeholder="Buscar por nombre de empleado o curso...">
            <i class="fas fa-search"></i>
        </div>
        <div class="filter-buttons">
            <button class="filter-btn active" onclick="filtrar('todos', this)">Todos</button>
            <button class="filter-btn" onclick="filtrar('Aprobado', this)">Aprobados</button>
            <button class="filter-btn" onclick="filtrar('Reprobado', this)">Reprobados</button>
        </div>
    </div>

    <!-- Tabla de Resultados -->
    <div class="table-container">
        <div class="table-header">
            <h3>Registro de Resultados</h3>
        </div>
        
        <table id="tablaResultados">
            <thead>
                <tr>
                    <th>Empleado</th>
                    <th>Curso</th>
                    <th>Puntaje</th>
                    <th>Estado</th>
                    <th>Fecha</th>
                </tr>
            </thead>
            <tbody>
                <?php if($result->num_rows == 0): ?>
                    <tr><td colspan="5" class="no-results">No hay resultados registrados</td></tr>
                <?php else: 
                    while($r = $result->fetch_assoc()):
                        $esAprobado = ($r['puntaje'] >= 60);
                ?>
                <tr>
                    <td class="employee-name"><?php echo htmlspecialchars($r['nombre']); ?></td>
                    <td class="course-name"><?php echo htmlspecialchars($r['titulo']); ?></td>
                    <td>
                        <div class="score-container">
                            <span class="score-text"><?php echo $r['puntaje']; ?>%</span>
                            <div class="progress-bar-container">
                                <div class="progress-bar-fill" style="width: <?php echo $r['puntaje']; ?>%"></div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="status-badge <?php echo $esAprobado ? 'aprobado' : 'reprobado'; ?>">
                            <?php echo $esAprobado ? 'Aprobado' : 'Reprobado'; ?>
                        </span>
                    </td>
                    <td class="date-text"><?php echo $r['fecha']; ?></td>
                </tr>
                <?php endwhile; endif; ?>
            </tbody>
        </table>

        <div class="table-footer">
            <p>© 2026 RiAlto - Sistema de Gestión</p>
        </div>
    </div>
</main>

<script>
    function filtrar(estado, btn) {
        document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        document.querySelectorAll("#tablaResultados tbody tr").forEach(f => {
            f.style.display = (estado === 'todos' || f.innerText.includes(estado)) ? "" : "none";
        });
    }

    document.getElementById("filtroTabla").addEventListener("keyup", function(){
        let val = this.value.toLowerCase();
        document.querySelectorAll("#tablaResultados tbody tr").forEach(f => {
            f.style.display = f.innerText.toLowerCase().includes(val) ? "" : "none";
        });
    });
</script>

</body>
</html>