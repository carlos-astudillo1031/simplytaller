<?php
// Cambiar la versión y la fecha al publicar nuevas mejoras.
$version_novedades = '2026-03-26-1';
$fecha_novedades = '2026-03-26';
$novedades = [
    [
        'titulo' => 'Nuevo reporte del taller',
        'descripcion' => 'Revisa cuánto has cobrado, cuánto queda por cobrar y cuáles son los repuestos y servicios más vendidos.',
        'accion' => 'Ver resumen del taller',
        'ruta' => 'public/reportes/dashboard'
    ],
    [
        'titulo' => 'Alertas de stock crítico',
        'descripcion' => 'En la lista de repuestos verás una fila roja y un icono de alerta cuando el stock llegue al mínimo o esté por debajo.',
        'accion' => 'Revisar lista de repuestos',
        'ruta' => 'public/config/repuestos'
    ]
];
$usuario_novedades = hash('sha256', base_url() . '|' . (string) session()->get('db_nombre') . '|' . (string) session()->get('id_usuario'));
// Este identificador se conserva mientras dure la sesión del usuario.
$sesion_novedades = session()->get('novedades_sesion');
if (!$sesion_novedades) {
    $sesion_novedades = uniqid('', true);
    session()->set('novedades_sesion', $sesion_novedades);
}
?>

<div class="modal fade" id="modalNovedades" tabindex="-1" aria-labelledby="tituloNovedades" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="tituloNovedades"><i class="fas fa-bell me-2"></i>Novedades de Simply Taller</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <div id="lista-novedades">
                    <?php foreach ($novedades as $novedad): ?>
                        <div class="mb-3">
                            <h6 class="mb-1"><?= esc($novedad['titulo']) ?></h6>
                            <p class="mb-0"><?= esc($novedad['descripcion']) ?></p>
                            <a href="<?= esc(base_url($novedad['ruta']), 'attr') ?>" class="small"><?= esc($novedad['accion']) ?> <i class="fas fa-arrow-right ms-1"></i></a>
                        </div>
                    <?php endforeach; ?>
                </div>
                <p id="sin-novedades" class="mb-0 d-none">No hay novedades publicadas por ahora.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-primary" id="leer-novedades" data-bs-dismiss="modal">Entendido</button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    let version = <?= json_encode($version_novedades) ?>;
    let fecha_publicacion = <?= json_encode($fecha_novedades) ?>;
    let clave = 'simplytaller_novedades_<?= $usuario_novedades ?>';
    let sesion = <?= json_encode($sesion_novedades) ?>;
    let modal = document.getElementById('modalNovedades');
    document.getElementById('btn-novedades').addEventListener('click', function() {
        if (typeof bootstrap !== 'undefined') bootstrap.Modal.getOrCreateInstance(modal).show();
    });
    let hoy = new Date();
    let fecha_hoy = hoy.getFullYear() + '-' + String(hoy.getMonth() + 1).padStart(2, '0') + '-' + String(hoy.getDate()).padStart(2, '0');
    let primera_vez = false;
    let leida = false;
    try {
        leida = localStorage.getItem(clave + '_version') === version;
        primera_vez = localStorage.getItem(clave + '_sesion') !== sesion;
        if (primera_vez) localStorage.setItem(clave + '_sesion', sesion);
    } catch (e) {
        // Si el navegador bloquea el almacenamiento, la campana sigue disponible.
    }
    if (fecha_hoy < fecha_publicacion) {
        document.getElementById('lista-novedades').classList.add('d-none');
        document.getElementById('sin-novedades').classList.remove('d-none');
        return;
    }

    let contador = document.getElementById('contador-novedades');
    contador.textContent = <?= count($novedades) ?>;
    contador.classList.toggle('d-none', leida);
    document.getElementById('leer-novedades').addEventListener('click', function() {
        contador.classList.add('d-none');
        try {
            localStorage.setItem(clave + '_version', version);
        } catch (e) {}
    });

    if (primera_vez && !leida && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(modal).show();
    }
});
</script>
