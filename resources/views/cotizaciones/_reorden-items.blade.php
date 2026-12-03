@push('styles')
<style>
    .drag-handle {
        cursor: grab;
        color: #9ca3af;
        user-select: none;
        width: 28px;
        transition: color .15s;
    }
    .drag-handle:hover { color: #374151; }
    .drag-handle:active { cursor: grabbing; }

    tr.fila-arrastrando {
        opacity: 0.45;
        background-color: #eef2ff !important;
    }
    tr.drag-over-top td {
        box-shadow: inset 0 2px 0 0 #206bc4;
    }
    tr.drag-over-bottom td {
        box-shadow: inset 0 -2px 0 0 #206bc4;
    }
    .btn-orden-item {
        padding: 0.15rem 0.3rem;
        line-height: 1;
    }
    .btn-orden-item:disabled {
        opacity: 0.25;
        pointer-events: none;
    }
</style>
@endpush

<script>
const HTML_CELDA_ARRASTRE = `<td class="align-middle text-center px-1 drag-handle" title="Arrastrar para mover">
    <x-icon name="grip-vertical" size="16" />
</td>`;

const HTML_CELDA_ACCIONES = `<td class="align-middle text-end text-nowrap px-1">
    <div class="btn-group btn-group-sm" role="group">
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-orden-item btn-orden-subir"
                title="Subir fila" onclick="moverFilaItem(this, -1)">
            <x-icon name="chevron-up" size="15" />
        </button>
        <button type="button" class="btn btn-sm btn-ghost-secondary btn-orden-item btn-orden-bajar"
                title="Bajar fila" onclick="moverFilaItem(this, 1)">
            <x-icon name="chevron-down" size="15" />
        </button>
        <button type="button" class="btn btn-sm btn-ghost-danger btn-orden-item"
                title="Eliminar fila" onclick="eliminarFilaItem(this)">
            <x-icon name="x" size="15" />
        </button>
    </div>
</td>`;

function actualizarBotonesOrden(tbody) {
    if (!tbody) return;
    const filas = tbody.querySelectorAll(':scope > tr');
    filas.forEach((tr, idx) => {
        const btnSubir = tr.querySelector('.btn-orden-subir');
        const btnBajar = tr.querySelector('.btn-orden-bajar');
        if (btnSubir) btnSubir.disabled = (idx === 0);
        if (btnBajar) btnBajar.disabled = (idx === filas.length - 1);
    });
}

function moverFilaItem(btn, dir) {
    const tr = btn.closest('tr');
    const tbody = tr?.parentElement;
    if (!tr || !tbody) return;

    if (dir < 0 && tr.previousElementSibling) {
        tbody.insertBefore(tr, tr.previousElementSibling);
    } else if (dir > 0 && tr.nextElementSibling) {
        tbody.insertBefore(tr.nextElementSibling, tr);
    }
    actualizarBotonesOrden(tbody);
}

function eliminarFilaItem(btn) {
    const tr = btn.closest('tr');
    const tbody = tr?.parentElement;
    if (!tr) return;
    tr.remove();
    actualizarBotonesOrden(tbody);
    if (typeof recalcular === 'function') recalcular();
}

function inicializarReordenTabla(tbodyId) {
    const tbody = document.getElementById(tbodyId);
    if (!tbody) return;

    let filaArrastrada = null;

    const limpiarIndicadores = () => {
        tbody.querySelectorAll('tr.drag-over-top, tr.drag-over-bottom').forEach(r => {
            r.classList.remove('drag-over-top', 'drag-over-bottom');
        });
    };

    // Solo permitir arrastre cuando se toma desde la agarradera ⋮⋮
    // para que el usuario pueda seleccionar texto dentro de los inputs normalmente.
    tbody.addEventListener('pointerdown', e => {
        const tr = e.target.closest('tr');
        if (tr) tr.draggable = !!e.target.closest('.drag-handle');
    });

    tbody.addEventListener('pointerup', e => {
        const tr = e.target.closest('tr');
        if (tr) tr.draggable = false;
    });

    tbody.addEventListener('dragstart', e => {
        const tr = e.target.closest('tr');
        if (!tr || tr.parentElement !== tbody) return;
        filaArrastrada = tr;
        tr.classList.add('fila-arrastrando');
        if (e.dataTransfer) {
            e.dataTransfer.effectAllowed = 'move';
            e.dataTransfer.setData('text/plain', '');
        }
    });

    tbody.addEventListener('dragover', e => {
        if (!filaArrastrada || filaArrastrada.parentElement !== tbody) return;
        e.preventDefault();
        const objetivo = e.target.closest('tr');
        if (!objetivo || objetivo.parentElement !== tbody || objetivo === filaArrastrada) {
            limpiarIndicadores();
            return;
        }
        const rect = objetivo.getBoundingClientRect();
        const esMitadSuperior = (e.clientY - rect.top) < (rect.height / 2);
        limpiarIndicadores();
        objetivo.classList.add(esMitadSuperior ? 'drag-over-top' : 'drag-over-bottom');
    });

    tbody.addEventListener('dragleave', e => {
        if (!tbody.contains(e.relatedTarget)) {
            limpiarIndicadores();
        }
    });

    tbody.addEventListener('drop', e => {
        if (!filaArrastrada || filaArrastrada.parentElement !== tbody) return;
        e.preventDefault();
        const objetivo = e.target.closest('tr');
        if (objetivo && objetivo.parentElement === tbody && objetivo !== filaArrastrada) {
            const rect = objetivo.getBoundingClientRect();
            const esMitadSuperior = (e.clientY - rect.top) < (rect.height / 2);
            tbody.insertBefore(filaArrastrada, esMitadSuperior ? objetivo : objetivo.nextSibling);
            actualizarBotonesOrden(tbody);
        }
        limpiarIndicadores();
    });

    tbody.addEventListener('dragend', () => {
        if (filaArrastrada) {
            filaArrastrada.classList.remove('fila-arrastrando');
            filaArrastrada.draggable = false;
            filaArrastrada = null;
        }
        limpiarIndicadores();
    });
}
</script>
