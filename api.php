<?php
@session_start();
require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$accion = trim((string)($_GET['action'] ?? $_POST['action'] ?? 'estado'));
$sidRaw = $_GET['sid'] ?? ($_POST['sid'] ?? ($_SESSION['user_sid'] ?? ''));
$sid = limpiarId((string)$sidRaw);

if ($sid === '') {
    echo json_encode(['ok' => false, 'error' => 'sid_invalido']);
    exit;
}

$sesiones = cargarSesiones();
if (!isset($sesiones[$sid]) || !is_array($sesiones[$sid])) {
    $sesiones[$sid] = [
        'ip' => obtenerIpCliente(),
        'estado' => 'activo',
        'destino' => 'carga',
        'ultimo_latido' => time(),
    ];
}

$s =& $sesiones[$sid];

switch ($accion) {
    case 'latido':
        $s['ultimo_latido'] = time();
        $s['desconectado_pendiente_desde'] = null;
        $s['estado_conexion'] = '🟢 Activo';
        guardarSesiones($sesiones);
        echo json_encode([
            'ok' => true,
            'sid' => $sid,
            'destino' => (string)($s['destino'] ?? 'carga'),
            'estado' => (string)($s['estado'] ?? 'activo'),
        ]);
        break;

    case 'desconectar':
        $s['desconectado_pendiente_desde'] = $s['desconectado_pendiente_desde'] ?? time();
        $s['estado_conexion'] = '⚪ Desconectado';
        guardarSesiones($sesiones);
        echo json_encode(['ok' => true, 'sid' => $sid]);
        break;

    case 'estado':
    default:
        $enLinea = estaEnLinea($s);
        $s['estado_conexion'] = $enLinea ? '🟢 Activo' : '⚪ Desconectado';
        echo json_encode([
            'ok' => true,
            'sid' => $sid,
            'en_linea' => $enLinea,
            'destino' => (string)($s['destino'] ?? 'carga'),
            'estado' => (string)($s['estado'] ?? 'activo'),
            'error' => !empty($s['error']),
        ]);
        break;
}