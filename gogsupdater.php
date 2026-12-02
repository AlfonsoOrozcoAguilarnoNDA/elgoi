<?php
/**
 * 🕵️ Sincronizador de Alta Seguridad 
 * Autodetector de Dominio, Ruta y Doble Validación Estricta
 * Licencia MIT
 * Autor: Alfonso Orozco Aguilar
 * Fecha : 25/03/2026 Actualizado 02 dic 2026
 * Actualización: Soporte para remoto 'gogs' / rama 'master' y validación de códigos de salida en Git
 * Pendiente    : Que verifique la IP antes de proceder 
 */

$current_path = getcwd();
$dominio = isset($_SERVER['HTTP_HOST']) ? $_SERVER['HTTP_HOST'] : 'localhost';
$confirmado_check = isset($_POST['confirmar_check']);
$confirmado_texto = isset($_POST['confirmar_texto']) ? trim($_POST['confirmar_texto']) : '';

// Remoto y rama objetivo en Gogs (ajusta si cambias de remoto o rama)
$remote = 'gogs';
$branch = 'master';
$target_ref = $remote . '/' . $branch;

/**
 * Ejecuta un comando de shell y detiene el flujo si devuelve código distinto de 0.
 */
function run_git_cmd(string $cmd, string $step_label): array
{
    $output = [];
    $exit_code = 0;
    $env_cmd = "HOME=/tmp " . $cmd;
    exec($env_cmd, $output, $exit_code);
    echo implode("\n", $output) . "\n";

    if ($exit_code !== 0) {
        echo "\n❌ FALLO EN [{$step_label}] (código de salida: {$exit_code}). Operación abortada.\n";
        echo "</pre>";
        echo '<br><a href="?">⬅️ Volver al Panel</a>';
        exit;
    }

    return $output;
}
function run_git_cmd2(string $cmd, string $step_label): array
{
    $output = [];
    $exit_code = 0;
    exec($cmd, $output, $exit_code);
    echo implode("\n", $output) . "\n";

    if ($exit_code !== 0) {
        echo "\n❌ FALLO EN [{$step_label}] (código de salida: {$exit_code}). Operación abortada.\n";
        echo "</pre>";
        echo '<br><a href="?">⬅️ Volver al Panel</a>';
        exit;
    }

    return $output;
}

echo "<h2 style='font-family:sans-serif;'>🌐 Dominio Detectado: <span style='color:red;'>" . htmlspecialchars($dominio) . "</span></h2>";
echo "<h3 style='font-family:sans-serif; color:gray;'>📁 Ruta Local: " . htmlspecialchars($current_path) . "</h3>";

// Aviso de Configuración Previa
echo "<div style='background:#e7f3ff; border-left:5px solid #2196F3; padding:15px; margin-bottom:20px; font-family:sans-serif;'>";
echo "<b>ℹ️ AVISO DE PROTOCOLO:</b> Sincronización configurada contra el remoto <code>" . htmlspecialchars($remote) . "</code> ";
echo "y rama <code>" . htmlspecialchars($target_ref) . "</code> en Gogs, ejecutándose bajo el usuario del servidor web (<code>www-data</code> en Debian).";
echo "</div>";

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $confirmado_check && $confirmado_texto === "SI") {

    echo "<pre style='background:#000; color:#0f0; padding:15px; border-radius:5px; font-family:monospace;'>";
    echo "🚨 VALIDACIÓN ACEPTADA EN [" . htmlspecialchars($dominio) . "]\n";
    echo "Objetivo remoto: " . htmlspecialchars($target_ref) . "\n";
    echo "Iniciando sincronización...\n\n";

    // ─────────────────────────────────────────────────────────────────────────
    // A. Registrar el directorio actual como seguro en la configuración de Git
    //    del usuario que ejecuta PHP (p. ej. www-data). Recuerda mantener
    //    `chown -R www-data:www-data` en el directorio del proyecto.
    // ─────────────────────────────────────────────────────────────────────────
    echo "🔐 [SAFE DIR] Registrando directorio como seguro para Git...\n";
    run_git_cmd(
        "git config --global --add safe.directory " . escapeshellarg($current_path) . " 2>&1",
        "SAFE DIR"
    );
    echo "   ✔ Directorio registrado: " . htmlspecialchars($current_path) . "\n\n";

    // ─────────────────────────────────────────────────────────────────────────
    // B. Fetch: Descarga los cambios del remoto configurado ('gogs').
    // ─────────────────────────────────────────────────────────────────────────
    echo "📡 [FETCH] Conectando con '" . htmlspecialchars($remote) . "' y descargando cambios...\n";
    run_git_cmd(
        "git -C " . escapeshellarg($current_path) . " fetch " . escapeshellarg($remote) . " 2>&1",
        "FETCH"
    );
    echo "\n";

    // ─────────────────────────────────────────────────────────────────────────
    // C. Reset Hard: Fuerza que el estado local sea idéntico a gogs/master.
    //    Descarta modificaciones locales en archivos trackeados por Git.
    //    Los archivos NO trackeados (como config.php) NO son afectados aquí.
    // ─────────────────────────────────────────────────────────────────────────
    echo "🔄 [RESET] Forzando espejo exacto del estado de '" . htmlspecialchars($target_ref) . "'...\n";
    run_git_cmd(
        "git -C " . escapeshellarg($current_path) . " reset --hard " . escapeshellarg($target_ref) . " 2>&1",
        "RESET"
    );
    echo "\n";

    // ─────────────────────────────────────────────────────────────────────────
    // D. Clean (opcional): Elimina archivos y carpetas no trackeados por Git.
    //
    //    🛡️ PROTECCIÓN ACTIVA: Se usa --exclude=config.php para preservar la
    //    configuración local del servidor durante la limpieza.
    // ─────────────────────────────────────────────────────────────────────────
    $borrar_basura = isset($_POST['borrar_basura']) && trim($_POST['borrar_basura']) === "SI";
    if ($borrar_basura) {
        echo "🧹 [CLEAN] Eliminando archivos huérfanos no trackeados por Git...\n";
        echo "   🛡️ config.php está EXCLUIDO de la limpieza (--exclude=config.php)\n";
        run_git_cmd(
            "git -C " . escapeshellarg($current_path) . " clean -fd --exclude=config.php 2>&1",
            "CLEAN"
        );
        echo "\n";
    } else {
        echo "⏭️  [CLEAN] Omitido por el usuario (no se borrarán archivos huérfanos).\n";
    }

    echo "\n✅ OPERACIÓN TERMINADA. El servidor está sincronizado con " . htmlspecialchars($target_ref) . ".";
    echo "</pre>";
    echo '<br><a href="?">⬅️ Volver al Panel</a>';

} else {

    // ─────────────────────────────────────────────────────────────────────────
    // Formulario de doble validación antes de ejecutar cualquier operación.
    // Se requiere: marcar el checkbox Y escribir "SI" en el campo de texto.
    // ─────────────────────────────────────────────────────────────────────────
    echo '<form method="POST" style="background:#fff3cd; padding:25px; border:2px solid #ffeeba; border-radius:10px; font-family:sans-serif; max-width:650px;">';
    echo '<h3 style="margin-top:0; color:#856404;">⚠️ Confirmación de Sincronización Forzada</h3>';
    echo '<p>Estás a punto de resetear el contenido en <b>' . htmlspecialchars($dominio) . '</b> hacia <b>' . htmlspecialchars($target_ref) . '</b>.</p>';

    echo '<label style="display:block; margin-bottom:15px; cursor:pointer;">';
    echo '<input type="checkbox" name="confirmar_check"> 1. Acepto que los archivos locales serán sobreescritos.';
    echo '</label>';

    echo '<div style="margin-bottom:20px;">';
    echo '2. Escribe <b>SI</b> para autorizar el Reset Hard:<br>';
    echo '<input type="text" name="confirmar_texto" placeholder="Escribe SI" style="padding:8px; width:100px; margin-top:5px; text-align:center;">';
    echo '</div>';

    echo '<div style="background:#f8d7da; padding:15px; border-radius:5px;">';
    echo '<b>🔥 OPCIONAL: ¿Borrar archivos que no están en Git?</b><br>';
    echo '<small style="color:#555;">🛡️ <code>config.php</code> está protegido y <b>nunca será borrado</b> por esta operación.</small><br><br>';
    echo 'Escribe <b>SI</b> para confirmar <code>git clean</code>: ';
    echo '<input type="text" name="borrar_basura" value="NO" placeholder="SI o NO" style="padding:5px; width:80px; text-align:center;">';
    echo '</div>';

    echo '<br><button type="submit" style="padding:15px; cursor:pointer; background:#dc3545; color:#fff; border:none; border-radius:5px; font-weight:bold; width:100%;">🚀 SINCRONIZAR AHORA</button>';
    echo '</form>';
}
?>
