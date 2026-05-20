<?php extend('layouts/backend_layout'); ?>

<?php section('content'); ?>

<div id="salons-page" class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h3 class="mb-0">Salonlar</h3>
        <button id="add-salon-btn" class="btn btn-primary">
            <i class="fas fa-plus me-2"></i>Yeni Salon
        </button>
    </div>

    <!-- Salon Listesi -->
    <div id="salon-list" class="row g-3"></div>

    <!-- Berber Atama Bölümü -->
    <div class="mt-5">
        <h5>Berber — Salon Ataması</h5>
        <p class="text-muted">Berberleri salonlara atayın veya salon bağlantısını kaldırın.</p>
        <div id="provider-list" class="row g-3"></div>
    </div>
</div>

<!-- Salon Ekle/Düzenle Modal -->
<div class="modal fade" id="salon-modal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="salon-modal-title">Salon Ekle</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="salon-id">
                <div class="mb-3">
                    <label class="form-label">Salon Adı <span class="text-danger">*</span></label>
                    <input type="text" id="salon-name" class="form-control" placeholder="Örn: Ahmet Berber Salonu">
                </div>
                <div class="mb-3">
                    <label class="form-label">Şehir</label>
                    <input type="text" id="salon-city" class="form-control" placeholder="İstanbul">
                </div>
                <div class="mb-3">
                    <label class="form-label">Telefon</label>
                    <input type="text" id="salon-phone" class="form-control" placeholder="0555 123 45 67">
                </div>
                <div class="mb-3">
                    <label class="form-label">Adres</label>
                    <input type="text" id="salon-address" class="form-control" placeholder="Cadde, Mahalle, İlçe">
                </div>
                <div class="mb-3">
                    <label class="form-label">Açıklama</label>
                    <textarea id="salon-description" class="form-control" rows="2"
                              placeholder="Salon hakkında kısa bilgi"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                <button type="button" id="save-salon-btn" class="btn btn-primary">Kaydet</button>
            </div>
        </div>
    </div>
</div>

<?php end_section('content'); ?>

<?php section('scripts'); ?>
<script>
(function () {
    'use strict';

    const SAVE_URL             = '<?= site_url('salons/save') ?>';
    const DELETE_URL           = '<?= site_url('salons/destroy') ?>';
    const ASSIGN_URL           = '<?= site_url('salons/assign_provider') ?>';
    const UNASSIGN_URL         = '<?= site_url('salons/unassign_provider') ?>';
    const GET_PROVIDERS_URL    = '<?= site_url('salons/get_providers') ?>';

    let salons    = <?= json_encode(script_vars('salons') ?? []) ?>;
    let providers = [];

    // -------------------------------------------------------------------------
    // Render
    // -------------------------------------------------------------------------

    function renderSalons() {
        const container = document.getElementById('salon-list');

        if (!salons.length) {
            container.innerHTML = '<div class="col-12"><p class="text-muted">Henüz salon eklenmemiş.</p></div>';
            return;
        }

        container.innerHTML = salons.map(s => `
            <div class="col-md-6 col-lg-4">
                <div class="card h-100">
                    <div class="card-body">
                        <h5 class="card-title">${esc(s.name)}</h5>
                        <p class="card-text text-muted small mb-1">
                            ${s.city ? '📍 ' + esc(s.city) : ''}
                            ${s.phone ? ' · 📞 ' + esc(s.phone) : ''}
                        </p>
                        ${s.description ? `<p class="card-text small">${esc(s.description)}</p>` : ''}
                        <span class="badge bg-success">${s.provider_count} berber</span>
                    </div>
                    <div class="card-footer d-flex gap-2">
                        <button class="btn btn-sm btn-outline-primary flex-fill"
                                onclick="editSalon(${s.id})">Düzenle</button>
                        <button class="btn btn-sm btn-outline-danger"
                                onclick="deleteSalon(${s.id})">Sil</button>
                    </div>
                </div>
            </div>
        `).join('');
    }

    function renderProviders() {
        const container = document.getElementById('provider-list');

        if (!providers.length) {
            container.innerHTML = '<div class="col-12"><p class="text-muted">Henüz berber eklenmemiş.</p></div>';
            return;
        }

        const salonOptions = salons.map(s =>
            `<option value="${s.id}">${esc(s.name)}</option>`
        ).join('');

        container.innerHTML = providers.map(p => {
            const name = esc((p.first_name || '') + ' ' + (p.last_name || ''));
            return `
                <div class="col-md-6 col-lg-4">
                    <div class="card h-100">
                        <div class="card-body">
                            <h6 class="card-title mb-1">${name}</h6>
                            <p class="text-muted small mb-2">${esc(p.email || '')}</p>
                            <div class="d-flex gap-2 align-items-center">
                                <select class="form-select form-select-sm" id="salon-select-${p.id}">
                                    <option value="">— Salon seç —</option>
                                    ${salonOptions}
                                </select>
                                <button class="btn btn-sm btn-primary" onclick="assignProvider(${p.id})">Ata</button>
                            </div>
                            ${p.salon_name
                                ? `<p class="mt-2 mb-0 small text-success">
                                       ✅ ${esc(p.salon_name)}
                                       <a href="#" class="text-danger ms-2" onclick="unassignProvider(${p.id}); return false;">Kaldır</a>
                                   </p>`
                                : '<p class="mt-2 mb-0 small text-muted">Salon atanmamış</p>'
                            }
                        </div>
                    </div>
                </div>
            `;
        }).join('');

        // Mevcut salon seçimini ayarla
        providers.forEach(p => {
            if (p.id_salon) {
                const sel = document.getElementById('salon-select-' + p.id);
                if (sel) sel.value = p.id_salon;
            }
        });
    }

    // -------------------------------------------------------------------------
    // CRUD
    // -------------------------------------------------------------------------

    window.editSalon = function (id) {
        const s = salons.find(x => x.id == id);
        if (!s) return;

        document.getElementById('salon-id').value          = s.id;
        document.getElementById('salon-name').value        = s.name || '';
        document.getElementById('salon-city').value        = s.city || '';
        document.getElementById('salon-phone').value       = s.phone || '';
        document.getElementById('salon-address').value     = s.address || '';
        document.getElementById('salon-description').value = s.description || '';
        document.getElementById('salon-modal-title').textContent = 'Salonu Düzenle';

        new bootstrap.Modal(document.getElementById('salon-modal')).show();
    };

    window.deleteSalon = function (id) {
        if (!confirm('Bu salonu silmek istediğinize emin misiniz?')) return;

        fetch(DELETE_URL + '/' + id, { method: 'DELETE' })
            .then(r => r.json())
            .then(() => location.reload())
            .catch(() => alert('Silme işlemi başarısız.'));
    };

    window.assignProvider = function (providerId) {
        const sel = document.getElementById('salon-select-' + providerId);
        const salonId = sel ? sel.value : '';

        if (!salonId) {
            alert('Lütfen bir salon seçin.');
            return;
        }

        fetch(ASSIGN_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ salon_id: salonId, provider_id: providerId }),
        })
            .then(r => r.json())
            .then(() => loadProviders())
            .catch(() => alert('Atama başarısız.'));
    };

    window.unassignProvider = function (providerId) {
        fetch(UNASSIGN_URL, {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ provider_id: providerId }),
        })
            .then(r => r.json())
            .then(() => loadProviders())
            .catch(() => alert('İşlem başarısız.'));
    };

    // -------------------------------------------------------------------------
    // Salon kaydet
    // -------------------------------------------------------------------------

    document.getElementById('add-salon-btn').addEventListener('click', function () {
        document.getElementById('salon-id').value          = '';
        document.getElementById('salon-name').value        = '';
        document.getElementById('salon-city').value        = '';
        document.getElementById('salon-phone').value       = '';
        document.getElementById('salon-address').value     = '';
        document.getElementById('salon-description').value = '';
        document.getElementById('salon-modal-title').textContent = 'Yeni Salon';

        new bootstrap.Modal(document.getElementById('salon-modal')).show();
    });

    document.getElementById('save-salon-btn').addEventListener('click', function () {
        const name = document.getElementById('salon-name').value.trim();
        if (!name) { alert('Salon adı zorunludur.'); return; }

        const body = new URLSearchParams({
            'salon[id]':          document.getElementById('salon-id').value,
            'salon[name]':        name,
            'salon[city]':        document.getElementById('salon-city').value,
            'salon[phone]':       document.getElementById('salon-phone').value,
            'salon[address]':     document.getElementById('salon-address').value,
            'salon[description]': document.getElementById('salon-description').value,
        });

        fetch(SAVE_URL, { method: 'POST', body })
            .then(r => r.json())
            .then(() => location.reload())
            .catch(() => alert('Kaydetme başarısız.'));
    });

    // -------------------------------------------------------------------------
    // Yardımcılar
    // -------------------------------------------------------------------------

    function loadProviders() {
        fetch(GET_PROVIDERS_URL)
            .then(r => r.json())
            .then(data => { providers = data; renderProviders(); })
            .catch(() => {});
    }

    function esc(str) {
        return String(str)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    // -------------------------------------------------------------------------
    // Init
    // -------------------------------------------------------------------------

    renderSalons();
    loadProviders();

}());
</script>
<?php end_section('scripts'); ?>
