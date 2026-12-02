<?php
$catalogo = require __DIR__ . '/../comun/operaciones.php';
$titulos = ['inicio'=>'Vista general','jugadores'=>'Jugadores','equipos'=>'Equipos','torneos'=>'Torneos','inscripciones'=>'Inscripciones'];
$titulo = $titulos[$servicio];
$operaciones = $catalogo[$servicio] ?? [];
function escapar($valor) { return htmlspecialchars((string)$valor, ENT_QUOTES, 'UTF-8'); }
?>
<!doctype html>
<html lang="es">
<head>
  <meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1">
  <title>GameHub · <?= escapar($titulo) ?></title>
  <meta name="description" content="Proyecto SOA: jugadores, equipos, torneos e inscripciones con PHP y SQLite.">
  <link rel="icon" href="/web/favicon.svg"><link rel="stylesheet" href="/web/estilos.css">
</head>
<body>
<aside class="sidebar"><a href="/" class="brand"><span>G</span><div>GAMEHUB<small>ARENA / CONTROL</small></div></a><p class="nav-label">ORGANIZA TU ARENA</p>
<nav class="nav" aria-label="Servicios"><a href="/" <?= $servicio==='inicio'?'aria-current="page"':'' ?>>◈ &nbsp; Vista general</a><?php foreach ($catalogo as $nombre=>$lista): ?><a href="#" data-servicio="<?= $nombre ?>" <?= $servicio===$nombre?'aria-current="page"':'' ?>><?= ['jugadores'=>'◎','equipos'=>'◇','torneos'=>'⚑','inscripciones'=>'▤'][$nombre] ?> &nbsp; <?= escapar($titulos[$nombre]) ?></a><?php endforeach; ?><a href="/docs/api.html">▤ &nbsp; Contratos API</a></nav><div class="sidebar-foot">Tu comunidad. Tu competencia.<small>Proyecto integrador · SOA</small></div></aside>
<div class="workspace"><header class="page-header"><div><span class="eyebrow">ESPACIO DEL ORGANIZADOR</span><h1><?= escapar($titulo) ?></h1></div><span class="avatar" aria-label="Administrador">AD</span></header>
<?php if ($servicio==='inicio'): ?>
<section class="hero"><div class="hero-copy"><span class="eyebrow">EL SIGUIENTE ENCUENTRO EMPIEZA AQUÍ</span><h2>Prepara la arena.<br><span>Reúne a tu equipo.</span></h2><p>De la primera inscripción al último lugar disponible.<br> Todo lo que necesitas para organizar tu comunidad.</p><a href="#" data-servicio="torneos" class="button">Crear un torneo</a></div><div class="arena-art" aria-hidden="true"><div class="orbit"></div><div class="orbit second"></div><div class="arena-mark">G<small>PLAY. CONNECT. COMPETE.</small></div></div></section>
<?php endif; ?>
<main class="container">
  <section class="access" aria-label="Acceso administrativo"><div><h2>Acceso de administrador</h2><p>Usa <code>claveAdmin</code> de tu archivo <code>configuracion.php</code>. Inicia sesión una sola vez para usar los cuatro servicios.</p></div><form id="acceso"><label for="clave">Clave de acceso</label><div class="inline"><input id="clave" type="password" autocomplete="off" required minlength="24"><button type="submit">Iniciar sesión</button><button type="button" id="salir" class="secondary" hidden>Cerrar sesión</button></div></form><p id="estado-acceso" role="status">Introduce la clave para consultar y modificar datos.</p></section>
  <div id="aviso" role="alert" hidden></div>
<?php if ($servicio==='inicio'): ?>
  <section class="stats" aria-label="Resumen de la comunidad"><div class="stat"><span>Torneos abiertos</span><strong id="total-torneos">—</strong><small>Listos para competir</small></div><div class="stat"><span>Jugadores</span><strong id="total-jugadores">—</strong><small>Miembros de tu comunidad</small></div><div class="stat"><span>Equipos</span><strong id="total-equipos">—</strong><small>Plantillas registradas</small></div><div class="stat"><span>Inscripciones activas</span><strong id="total-inscripciones">—</strong><small>Lugares confirmados</small></div></section>
<section><div class="section-title"><div><span class="eyebrow">TU CALENDARIO COMPETITIVO</span><h2>Próximos torneos</h2></div><a href="#" data-servicio="torneos">Ver todos</a></div><div id="proximos" class="tournament-grid"><p class="empty">Introduce tu clave para ver los próximos torneos y las estadísticas.</p></div></section>
<section><div class="section-title"><h2>Tu comunidad</h2><button class="secondary" id="comprobar">Comprobar conexión</button></div><div class="service-grid"><?php foreach ($catalogo as $nombre=>$lista): ?><article class="service-card"><span class="service-symbol" aria-hidden="true"><?= ['jugadores'=>'◎','equipos'=>'◇','torneos'=>'⚑','inscripciones'=>'▤'][$nombre] ?></span><h3><?= escapar($titulos[$nombre]) ?></h3><p><?= ['jugadores'=>'Registra los participantes y sus datos de contacto.','equipos'=>'Organiza las plantillas y elige a sus capitanes.','torneos'=>'Define el videojuego, la modalidad y los cupos.','inscripciones'=>'Valida participantes y confirma su lugar.'][$nombre] ?></p><span class="health" id="salud-<?= $nombre ?>">Sin comprobar</span><a class="button" href="#" data-servicio="<?= $nombre ?>">Abrir servicio</a></article><?php endforeach; ?></div></section>
  <section class="guide"><h2>Prueba el proceso completo</h2><ol><li>Crea dos jugadores y anota sus IDs.</li><li>Crea un equipo con ambos IDs e incluye al capitán.</li><li>Crea un torneo «Por equipos», tamaño 2 y fecha futura. Cambia su estado a «Abierto».</li><li>En Inscripciones, envía el ID del torneo y del equipo. El sistema consultará a los otros tres servicios.</li></ol><p>Una inscripción duplicada se rechaza. Cancelarla libera el lugar y conserva su historial.</p></section>
<?php else: ?>
  <section><div class="section-title"><h2>Registros de <?= escapar(strtolower($titulo)) ?></h2><button class="secondary" id="actualizar-lista">Actualizar lista</button></div><p class="muted">Los IDs de esta tabla se utilizan en los formularios. Selecciona «Editar» para cargar los datos.</p><div id="tabla" class="table-wrap"><p class="empty">Introduce tu clave y actualiza la lista.</p></div></section>
  <section><div class="section-title"><h2>Operaciones disponibles</h2><a href="/docs/contratos/<?= $servicio ?>.openapi.json" target="_blank" rel="noopener">Ver OpenAPI</a></div>
  <?php foreach ($operaciones as [$nombre,$metodo,$etiqueta,$descripcion,$campos]): ?>
    <details class="operation" id="op-<?= $nombre ?>"><summary><span class="method <?= strtolower($metodo) ?>"><?= $metodo ?></span><strong><?= escapar($etiqueta) ?></strong><code><?= $nombre ?>.php</code></summary><div class="operation-body"><p><?= escapar($descripcion) ?></p><form data-operacion="<?= $nombre ?>" data-metodo="<?= $metodo ?>"><div class="fields">
      <?php foreach ($campos as $campo): [$clave,$label,$tipo,$obligatorio]=$campo; ?>
      <label><?= escapar($label) ?><?= $obligatorio?' *':'' ?>
      <?php if ($tipo==='select'): ?><select name="<?= $clave ?>" <?= $obligatorio?'required':'' ?>><?php foreach ($campo[4] as $opcion): ?><option><?= escapar($opcion) ?></option><?php endforeach; ?></select>
      <?php else: ?><input name="<?= $clave ?>" type="<?= $tipo ?>" <?= $obligatorio?'required':'' ?> <?= $tipo==='number'?'min="1" step="1"':'' ?> <?= $clave==='integrantes'?'placeholder="1,2,3"':'' ?> <?= $clave==='notas'?'maxlength="300"':'' ?>><?php endif; ?></label>
      <?php endforeach; ?></div><p class="request-preview"><code><?= $metodo ?> /<?= $servicio ?>/<?= $nombre ?>.php</code></p><button type="submit">Ejecutar <?= escapar($etiqueta) ?></button></form><div class="response" hidden><div class="response-heading">Respuesta JSON <strong class="status"></strong></div><pre aria-live="polite"></pre></div></div></details>
  <?php endforeach; ?></section>
<?php endif; ?>
</main>
<footer class="container">GameHub · Arena <span>Enrique Anzures Morales y Reyes Caballero Zacarias</span></footer>
</div>
<script>window.servicioActual = <?= json_encode($servicio) ?>;</script>
<script src="/web/app.js"></script>
</body></html>
