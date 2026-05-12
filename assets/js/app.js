// ============================================================
// SISTEMA RH — JavaScript principal
// ============================================================

// APP_URL disponible globalmente (definido en PHP)
const APP_URL = document.querySelector('meta[name="app-url"]')?.content || '';

// Confirmación de eliminación
document.addEventListener('DOMContentLoaded', function () {

    // Confirmar eliminar
    document.querySelectorAll('[data-confirm]').forEach(el => {
        el.addEventListener('click', function (e) {
            const msg = this.dataset.confirm || '¿Estás seguro de realizar esta acción?';
            if (!confirm(msg)) e.preventDefault();
        });
    });

    // Auto-cerrar alertas
    setTimeout(() => {
        document.querySelectorAll('.alert.alert-success, .alert.alert-info').forEach(a => {
            const bsAlert = bootstrap.Alert.getOrCreateInstance(a);
            bsAlert.close();
        });
    }, 4000);

    // Búsqueda en tabla en tiempo real
    const searchInput = document.getElementById('searchInput');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const term = this.value.toLowerCase();
            document.querySelectorAll('table tbody tr').forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }

    // Preview de foto al seleccionar archivo
    const fotoInput = document.getElementById('foto');
    if (fotoInput) {
        fotoInput.addEventListener('change', function () {
            const preview = document.getElementById('fotoPreview');
            const placeholder = document.getElementById('fotoPlaceholder');
            if (this.files && this.files[0] && preview) {
                const reader = new FileReader();
                reader.onload = e => { 
                    preview.src = e.target.result; 
                    preview.style.display = 'block'; 
                    if (placeholder) placeholder.style.display = 'none';
                };
                reader.readAsDataURL(this.files[0]);
            }
        });
    }

    // Tooltip Bootstrap
    document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => {
        new bootstrap.Tooltip(el);
    });

    // Puestos dependientes de departamento (en formularios)
    const selectDepto = document.getElementById('departamento_id');
    const selectPuesto = document.getElementById('puesto_id');
    if (selectDepto && selectPuesto) {
        selectDepto.addEventListener('change', function () {
            const deptoId = this.value;
            const currentPuesto = selectPuesto.dataset.current || '';
            fetch(APP_URL + '/modules/catalogos/get_puestos.php?departamento_id=' + deptoId)
                .then(r => r.json())
                .then(data => {
                    selectPuesto.innerHTML = '<option value="">— Selecciona puesto —</option>';
                    data.forEach(p => {
                        const opt = document.createElement('option');
                        opt.value = p.id;
                        opt.textContent = p.nombre;
                        if (p.id == currentPuesto) opt.selected = true;
                        selectPuesto.appendChild(opt);
                    });
                });
        });
    }

    // --- Validaciones de CURP, RFC y Edad en tiempo real ---
    const curpInput = document.getElementById('curp');
    const rfcInput = document.getElementById('rfc');
    const fechaNacInput = document.getElementById('fecha_nacimiento');

    if (curpInput) {
        curpInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            const regex = /^[A-Z]{4}[0-9]{6}[H,M][A-Z]{5}[A-Z0-9]{2}$/;
            if (this.value && !regex.test(this.value)) {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
        });
    }

    if (rfcInput) {
        rfcInput.addEventListener('input', function() {
            this.value = this.value.toUpperCase();
            const regex = /^[A-ZÑ&]{4}[0-9]{6}[A-Z0-9]{3}$/;
            if (this.value && !regex.test(this.value)) {
                this.classList.add('is-invalid');
            } else {
                this.classList.remove('is-invalid');
            }
        });
    }

    if (fechaNacInput) {
        fechaNacInput.addEventListener('change', function() {
            const fecha = new Date(this.value);
            const hoy = new Date();
            let edad = hoy.getFullYear() - fecha.getFullYear();
            const m = hoy.getMonth() - fecha.getMonth();
            if (m < 0 || (m === 0 && hoy.getDate() < fecha.getDate())) {
                edad--;
            }
            if (this.value && edad < 18) {
                this.classList.add('is-invalid');
                let feedback = this.nextElementSibling;
                if (!feedback || !feedback.classList.contains('invalid-feedback')) {
                    feedback = document.createElement('div');
                    feedback.className = 'invalid-feedback';
                    this.parentNode.appendChild(feedback);
                }
                feedback.textContent = 'Debe ser mayor de 18 años (Edad actual: ' + edad + ')';
            } else {
                this.classList.remove('is-invalid');
            }
        });
    }

    // --- Autorelleno de dirección por C.P. ---
    const cpInput = document.getElementById('codigo_postal');
    const estadoInput = document.getElementById('estado');
    const municipioInput = document.getElementById('municipio');
    const coloniaInput = document.getElementById('colonia');

    if (cpInput && estadoInput && municipioInput) {
        cpInput.addEventListener('input', function() {
            const cp = this.value.trim();
            if (cp.length === 5) {
                // Usamos la API pública de Zippopotam.us para México
                fetch(`https://api.zippopotam.us/mx/${cp}`)
                    .then(response => {
                        if (!response.ok) throw new Error('C.P. no encontrado');
                        return response.json();
                    })
                    .then(data => {
                        if (data.places && data.places.length > 0) {
                            const place = data.places[0];
                            estadoInput.value = place['state'];
                            
                            // En Zippopotam MX: 
                            // 'place name' suele ser la Colonia
                            // 'community' suele ser el Municipio (si está disponible)
                            const municipio = place['community'] || "";
                            const colonia = place['place name'];

                            municipioInput.value = municipio;
                            
                            if (coloniaInput) {
                                coloniaInput.value = colonia;
                            }
                            
                            // Quitar marcas de error si existían
                            cpInput.classList.remove('is-invalid');
                        }
                    })
                    .catch(error => {
                        console.error('Error al buscar C.P.:', error);
                        // No marcamos como error automáticamente porque la API puede fallar por otras razones
                    });
            }
        });
    }
});
