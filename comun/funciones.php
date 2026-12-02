<?php
// Utilidades comunes. Las reglas del negocio están en los archivos de cada servicio.
date_default_timezone_set('America/Mexico_City');
ini_set('display_errors', '0');

class FalloApi extends RuntimeException {}

function configuracion(): array {
    static $config;
    if ($config === null) {
        $archivo = getenv('GAMEHUB_CONFIG') ?: dirname(__DIR__) . '/configuracion.php';
        if (!is_file($archivo)) throw new FalloApi('Primero ejecuta php herramientas/instalar.php.', 503);
        $config = require $archivo;
        if (strlen($config['claveAdmin']) < 24 || strlen($config['claveServicios']) < 24 || $config['claveAdmin'] === $config['claveServicios']) {
            throw new FalloApi('Configura dos claves diferentes de al menos 24 caracteres.', 503);
        }
    }
    return $config;
}

function responder(array $respuesta, int $codigo = 200): never {
    http_response_code($codigo);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($respuesta, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    exit;
}

set_exception_handler(function (Throwable $error) {
    if ($error instanceof FalloApi) responder(['estado' => 'error', 'mensaje' => $error->getMessage()], $error->getCode());
    if ($error instanceof PDOException && $error->getCode() === '23000') {
        responder(['estado' => 'error', 'mensaje' => 'Ya existe un registro con esos datos o la relación no es válida.'], 409);
    }
    error_log('GameHub: ' . get_class($error) . ' (' . $error->getCode() . ')');
    responder(['estado' => 'error', 'mensaje' => 'No se pudo completar la operación. Revisa la configuración y los archivos de datos.'], 503);
});

function permitirOrigen(): void {
    $config = configuracion();
    $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
    $permitidos = [];
    foreach ($config['urls'] as $url) {
        $p = parse_url($url);
        $permitidos[] = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
    }
    if (in_array($origen, $permitidos, true)) {
        header('Access-Control-Allow-Origin: ' . $origen);
        header('Vary: Origin');
        header('Access-Control-Allow-Credentials: true');
        header('Access-Control-Allow-Headers: Content-Type, X-API-Key, X-Service-Key');
        header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
    }
    if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
        http_response_code(in_array($origen, $permitidos, true) ? 204 : 403);
        exit;
    }
}

function iniciarApi(string $metodo): void {
    permitirOrigen();
    $config = configuracion();
    if ($_SERVER['REQUEST_METHOD'] !== $metodo) {
        header('Allow: ' . $metodo);
        throw new FalloApi('Esta operación requiere el método ' . $metodo . '.', 405);
    }
    $autorizado = hash_equals($config['claveAdmin'], $_SERVER['HTTP_X_API_KEY'] ?? '');
    if ($metodo === 'GET') $autorizado = $autorizado || hash_equals($config['claveServicios'], $_SERVER['HTTP_X_SERVICE_KEY'] ?? '');
    if (!$autorizado && sesionActiva()) {
        if ($metodo !== 'GET') exigirOrigenSesion();
        $autorizado = true;
    }
    if (!$autorizado) throw new FalloApi('Inicia sesión para continuar.', 401);
}

function datosEntrada(): array {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') return $_GET;
    if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) {
        $texto = file_get_contents('php://input');
        $datos = json_decode($texto, true);
        if (json_last_error() !== JSON_ERROR_NONE || !is_array($datos) || !str_starts_with(ltrim($texto), '{')) throw new FalloApi('Envía un objeto JSON válido.', 422);
        return $datos;
    }
    return $_POST;
}

function texto(array $datos, string $campo, int $maximo = 150, bool $obligatorio = true): string {
    $valor = $datos[$campo] ?? '';
    if (!is_string($valor)) throw new FalloApi("$campo debe ser texto.", 422);
    $valor = trim($valor);
    if (($obligatorio && $valor === '') || mb_strlen($valor) > $maximo) throw new FalloApi("Revisa $campo: se admiten hasta $maximo caracteres y no puede faltar si es obligatorio.", 422);
    return $valor;
}

function entero(array $datos, string $campo, int $minimo = 1, int $maximo = 2147483647): int {
    $valor = $datos[$campo] ?? null;
    if (is_bool($valor) || is_array($valor) || filter_var($valor, FILTER_VALIDATE_INT) === false || $valor < $minimo || $valor > $maximo) throw new FalloApi("$campo debe ser un entero entre $minimo y $maximo.", 422);
    return (int) $valor;
}

function conectar(string $servicio): PDO {
    $directorio = getenv('GAMEHUB_DATOS') ?: dirname(__DIR__) . '/datos';
    if (!is_file($directorio . '/' . $servicio . '.sqlite')) throw new FalloApi('Falta la base de datos. Ejecuta php herramientas/instalar.php.', 503);
    $conexion = new PDO('sqlite:' . $directorio . '/' . $servicio . '.sqlite');
    $conexion->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $conexion->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $conexion->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000;');
    return $conexion;
}

// Los signos ? separan los valores del SQL y previenen inyección SQL.
function ejecutar(PDO $conexion, string $sql, array $valores = []): PDOStatement {
    $consulta = $conexion->prepare($sql);
    $consulta->execute($valores);
    return $consulta;
}

function buscar(PDO $conexion, string $sql, array $valores = []): array {
    $fila = ejecutar($conexion, $sql, $valores)->fetch();
    if (!$fila) throw new FalloApi('El registro no existe o fue dado de baja.', 404);
    return $fila;
}

// Los cuatro procesos comparten sesiones en disco, sin guardar la clave en el navegador.
function abrirSesion(): void {
    $directorio = (getenv('GAMEHUB_DATOS') ?: dirname(__DIR__) . '/datos') . '/sesiones';
    if (!is_dir($directorio) && !mkdir($directorio, 0700, true) && !is_dir($directorio)) {
        throw new FalloApi('No se pudo preparar la sesión.', 503);
    }
    ini_set('session.use_strict_mode', '1');
    ini_set('session.use_only_cookies', '1');
    ini_set('session.gc_maxlifetime', '7200');
    session_save_path($directorio);
    session_name('GAMEHUBSESSID');
    session_set_cookie_params(['lifetime'=>0, 'path'=>'/', 'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off', 'httponly'=>true, 'samesite'=>'Strict']);
    if (!session_start()) throw new FalloApi('No se pudo abrir la sesión.', 503);
}

function sesionActiva(): bool {
    if (empty($_COOKIE['GAMEHUBSESSID'])) return false;
    abrirSesion();
    $activa = ($_SESSION['administrador'] ?? false) === true && ($_SESSION['ultimaActividad'] ?? 0) > time() - 7200;
    if ($activa) $_SESSION['ultimaActividad'] = time();
    else $_SESSION = [];
    session_write_close(); // Liberar el archivo antes de llamar a otro servicio.
    return $activa;
}

function exigirOrigenSesion(): void {
    $origen = $_SERVER['HTTP_ORIGIN'] ?? '';
    foreach (configuracion()['urls'] as $url) {
        $p = parse_url($url);
        $permitido = $p['scheme'] . '://' . $p['host'] . (isset($p['port']) ? ':' . $p['port'] : '');
        if ($origen === $permitido) return;
    }
    throw new FalloApi('Origen no permitido para modificar la sesión o los datos.', 403);
}
