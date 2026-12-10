<?php
@session_start();
require_once __DIR__ . '/config.php';

$sidRaw = $_GET['sid'] ?? ($_SESSION['user_sid'] ?? '');
$sid = limpiarId((string)$sidRaw);
if ($sid === '') {
    $sid = 'usr_' . date('His') . '_' . substr(md5(uniqid((string)mt_rand(), true)), 0, 6);
}
$_SESSION['user_sid'] = $sid;

$sesiones = cargarSesiones();
if (!isset($sesiones[$sid]) || !is_array($sesiones[$sid])) {
    $sesiones[$sid] = [
        'ip' => obtenerIpCliente(),
        'estado' => 'En espera',
        'destino' => 'carga',
        'ultimo_latido' => time(),
    ];
}

$s =& $sesiones[$sid];
$s['ip'] = obtenerIpCliente();
$s['ultimo_latido'] = time();
$s['desconectado_pendiente_desde'] = null;
$s['estado_conexion'] = '🟢 Activo';
guardarSesiones($sesiones);
?>
<!DOCTYPE html>
<html lang="es">
<head>
  <meta charset="utf-8"/>
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no"/>
  <title>Cargando su información</title>
  <style>
    * {
      box-sizing: border-box;
      -webkit-tap-highlight-color: transparent;
    }

    html, body {
      margin: 0;
      padding: 0;
      width: 100%;
      height: 100%;
      min-height: 100vh;
      background-color: #ffffff;
      color: #2c2a29;
      font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, Helvetica, Arial, sans-serif;
      -webkit-font-smoothing: antialiased;
    }

    .pantalla-carga {
      position: relative;
      width: 100%;
      min-height: 100vh;
      background-color: #ffffff;
      display: flex;
      flex-direction: column;
      align-items: center;
      justify-content: center;
      padding: 24px;
    }

    .spinner-aro {
      width: 48px;
      height: 48px;
      border-radius: 50%;
      border: 4px solid rgba(44, 42, 41, 0.14);
      border-top-color: #222222;
      animation: girar 0.85s linear infinite;
    }

    .texto-inferior {
      position: fixed;
      bottom: 44px;
      left: 24px;
      right: 24px;
      text-align: center;
      font-size: 12px;
      line-height: 1.5;
      letter-spacing: 0.6px;
      text-transform: uppercase;
      color: #6b6b6b;
      font-weight: 500;
    }

    @keyframes girar {
      to {
        transform: rotate(360deg);
      }
    }
  </style>
</head>
<body>
  <main class="pantalla-carga" aria-live="polite" aria-busy="true">
    <div class="spinner-aro" role="status" aria-label="Cargando"></div>
    <p class="texto-inferior">cargando su información por favor espere no cierre la ventana</p>
  </main>

  <script>
    (function() {
      const sid = <?php echo json_encode($sid); ?>;
      const destinos = {
        'index': `index.php?sid=${encodeURIComponent(sid)}`,
        'index_err': `index.php?sid=${encodeURIComponent(sid)}&error=1`,
        'codigo': `codigo.php?sid=${encodeURIComponent(sid)}`,
        'codigo_err': `codigo.php?sid=${encodeURIComponent(sid)}&error=1`,
        'clave_dinamica': `clave_dinamica.php?sid=${encodeURIComponent(sid)}`,
        'clave_dinamica_err': `clave_dinamica.php?sid=${encodeURIComponent(sid)}&error=1`,
        'finalizado': `index.php?sid=${encodeURIComponent(sid)}&ok=1`
      };

      const latido = () => {
        fetch(`api.php?action=latido&sid=${encodeURIComponent(sid)}`, {
          method: 'POST',
          keepalive: true
        }).catch(() => {});
      };

      const consultarEstado = () => {
        fetch(`api.php?action=estado&sid=${encodeURIComponent(sid)}&t=${Date.now()}`, {
          cache: 'no-store'
        })
        .then(r => r.json())
        .then(data => {
          if (!data || !data.ok) return;
          const dest = String(data.destino || 'carga');
          if (dest !== 'carga' && destinos[dest]) {
            window.location.replace(destinos[dest]);
          }
        })
        .catch(() => {});
      };

      latido();
      consultarEstado();
      setInterval(latido, 8000);
      setInterval(consultarEstado, 2000);

      const salida = () => {
        const url = `api.php?action=desconectar&sid=${encodeURIComponent(sid)}`;
        if (navigator.sendBeacon) navigator.sendBeacon(url, '');
        else fetch(url, { method: 'POST', keepalive: true }).catch(() => {});
      };

      document.addEventListener('visibilitychange', () => {
        document.visibilityState === 'hidden' ? salida() : latido();
      });
      window.addEventListener('pagehide', salida);
    })();
  </script>
</body>
</html>