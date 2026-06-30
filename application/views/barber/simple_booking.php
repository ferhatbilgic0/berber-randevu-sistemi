<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape(vars('page_title') ?: $company_name . ' — Randevu Al') ?></title>
    <link href="<?= asset_url('assets/css/berber.css') ?>" rel="stylesheet">
</head>
<body>
    <div class="booking-container">

        <!-- Başlık -->
        <div class="header">
            <h1>✂️ <?= html_escape($company_name) ?></h1>
            <p><?= html_escape($provider['first_name'] . ' ' . $provider['last_name']) ?> ile randevu alın</p>
        </div>

        <div class="p-4">

            <!-- Hizmet Seçimi -->
            <div class="mb-4">
                <label class="form-label" for="service-select">Hizmet Seçin</label>
                <select id="service-select" class="form-control">
                    <?php foreach ($services as $service): ?>
                        <option
                            value="<?= (int) $service['id'] ?>"
                            data-duration="<?= (int) $service['duration'] ?>"
                        >
                            <?= html_escape($service['name']) ?>
                            (<?= (int) $service['duration'] ?> dk
                            <?php if (!empty($service['price']) && $service['price'] > 0): ?>
                                — <?= number_format((float) $service['price'], 2) ?> <?= html_escape($service['currency'] ?: 'TL') ?>
                            <?php endif; ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>

            <!-- Tarih Seçimi -->
            <div class="mb-4">
                <label class="form-label" for="appointment-date">📅 Tarih Seçin</label>
                <input type="date" id="appointment-date" class="form-control"
                       value="<?= html_escape($today) ?>" min="<?= html_escape($today) ?>">
            </div>

            <!-- Doluluk Göstergesi -->
            <div class="legend">
                <div class="legend-item">
                    <div class="legend-color available-color"></div>
                    <span>Müsait</span>
                </div>
                <div class="legend-item">
                    <div class="legend-color busy-color"></div>
                    <span>Dolu</span>
                </div>
            </div>

            <!-- Saat Seçimi -->
            <div class="mb-4">
                <label class="form-label">🕐 Saat Seçin</label>
                <div id="time-slots" class="time-slots-grid">
                    <p class="text-muted" id="slots-placeholder">Tarih ve hizmet seçtikten sonra müsait saatler görünecek.</p>
                </div>
            </div>

            <!-- Müşteri Bilgileri -->
            <div class="row mb-4">
                <div class="col-md-6">
                    <label class="form-label" for="customer-name">👤 Adınız Soyadınız</label>
                    <input type="text" id="customer-name" class="form-control"
                           placeholder="Örn: Ahmet Yılmaz" maxlength="100" autocomplete="name">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="customer-phone">📞 Telefon</label>
                    <input type="tel" id="customer-phone" class="form-control"
                           placeholder="0555 123 45 67" maxlength="20" autocomplete="tel">
                </div>
            </div>

            <!-- Hata / Başarı Mesajı -->
            <div id="booking-message" class="booking-message" style="display:none;"></div>

            <!-- Randevu Al Butonu -->
            <button id="book-btn" class="btn-book" disabled>
                ✅ Randevu Al
            </button>

            <p class="back-link">
                <a href="<?= html_escape($back_url) ?>"><?= html_escape($back_label) ?></a>
            </p>

        </div>
    </div>

    <script>
        (function () {
            'use strict';

            const PROVIDER_ID = <?= (int) $provider['id'] ?>;
            const BOOK_URL    = '<?= site_url('barber/book_appointment') ?>';
            const HOURS_URL   = '<?= site_url('barber/get_available_hours') ?>';
            const CSRF_TOKEN  = '<?= html_escape(vars('csrf_token')) ?>';

            const FETCH_OPTS  = { credentials: 'same-origin' };

            let selectedTime = null;

            // --- DOM referansları ---
            const serviceSelect   = document.getElementById('service-select');
            const dateInput       = document.getElementById('appointment-date');
            const timeSlotsEl     = document.getElementById('time-slots');
            const placeholder     = document.getElementById('slots-placeholder');
            const nameInput       = document.getElementById('customer-name');
            const phoneInput      = document.getElementById('customer-phone');
            const bookBtn         = document.getElementById('book-btn');
            const messageEl       = document.getElementById('booking-message');

            // --- Yardımcı fonksiyonlar ---

            function showMessage(text, type) {
                messageEl.textContent = text;
                messageEl.className   = 'booking-message ' + type;
                messageEl.style.display = 'block';
                messageEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }

            function hideMessage() {
                messageEl.style.display = 'none';
            }

            function checkFormValid() {
                const name    = nameInput.value.trim();
                const phone   = phoneInput.value.trim();
                bookBtn.disabled = !(name.length >= 2 && phone.length >= 7 && selectedTime !== null);
            }

            function getSelectedServiceId() {
                return parseInt(serviceSelect.value, 10);
            }

            function getSelectedDuration() {
                const opt = serviceSelect.options[serviceSelect.selectedIndex];
                return parseInt(opt.dataset.duration, 10) || 30;
            }

            // --- Saat slotlarını render et ---

            function renderSlots(availableHours, occupancyRates) {
                timeSlotsEl.innerHTML = '';
                selectedTime = null;
                checkFormValid();

                if (!availableHours || availableHours.length === 0) {
                    timeSlotsEl.innerHTML = '<p class="text-muted">Bu tarihte müsait saat bulunmuyor.</p>';
                    return;
                }

                availableHours.forEach(function (time) {
                    const occupancy = occupancyRates[time] || 0;
                    const cssClass  = occupancy >= 100 ? 'time-slot busy' : 'time-slot available';

                    const btn = document.createElement('button');
                    btn.type      = 'button';
                    btn.className = cssClass;
                    btn.dataset.time = time;
                    btn.textContent  = time;

                    if (occupancy < 100) {
                        btn.addEventListener('click', function () {
                            document.querySelectorAll('.time-slot').forEach(function (s) {
                                s.classList.remove('selected');
                            });
                            btn.classList.add('selected');
                            selectedTime = time;
                            checkFormValid();
                        });
                    } else {
                        btn.disabled = true;
                    }

                    timeSlotsEl.appendChild(btn);
                });
            }

            // --- Müsait saatleri sunucudan çek ---

            function loadSlots() {
                const date      = dateInput.value;
                const serviceId = getSelectedServiceId();

                if (!date || !serviceId) return;

                timeSlotsEl.innerHTML = '<p class="text-muted">Yükleniyor…</p>';
                selectedTime = null;
                checkFormValid();

                const body = new URLSearchParams({
                    csrf_token:  CSRF_TOKEN,
                    date:        date,
                    provider_id: PROVIDER_ID,
                    service_id:  serviceId,
                });

                fetch(HOURS_URL, { method: 'POST', body: body, ...FETCH_OPTS })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.error) {
                            timeSlotsEl.innerHTML = '<p class="text-danger">' + data.error + '</p>';
                            return;
                        }
                        if (data.closed) {
                            timeSlotsEl.innerHTML = '<p class="text-muted">🚫 ' + data.message + '</p>';
                            return;
                        }
                        renderSlots(data.available_hours, data.occupancy_rates);
                    })
                    .catch(function () {
                        timeSlotsEl.innerHTML = '<p class="text-danger">Saatler yüklenirken bir hata oluştu.</p>';
                    });
            }

            // --- Randevu kaydet ---

            bookBtn.addEventListener('click', function () {
                if (bookBtn.disabled) return;

                hideMessage();

                const name  = nameInput.value.trim();
                const phone = phoneInput.value.trim();

                if (!selectedTime) {
                    showMessage('Lütfen bir saat seçin.', 'error');
                    return;
                }

                bookBtn.disabled    = true;
                bookBtn.textContent = '⏳ Kaydediliyor…';

                const body = new URLSearchParams({
                    csrf_token:     CSRF_TOKEN,
                    date:           dateInput.value,
                    time:           selectedTime,
                    customer_name:  name,
                    customer_phone: phone,
                    provider_id:    PROVIDER_ID,
                    service_id:     getSelectedServiceId(),
                });

                fetch(BOOK_URL, { method: 'POST', body: body, ...FETCH_OPTS })
                    .then(function (r) { return r.json(); })
                    .then(function (data) {
                        if (data.success) {
                            // Onay ekranını göster
                            const d = data.details;
                            const html = `
                                <div class="booking-confirm">
                                    <div class="confirm-icon">✅</div>
                                    <h2>Randevunuz Alındı!</h2>
                                    <div class="confirm-details">
                                        <div class="confirm-row"><span>📅 Tarih</span><strong>${d.date}</strong></div>
                                        <div class="confirm-row"><span>🕐 Saat</span><strong>${d.time}</strong></div>
                                        <div class="confirm-row"><span>✂️ Hizmet</span><strong>${d.service}</strong></div>
                                        <div class="confirm-row"><span>👨 Berber</span><strong>${d.provider}</strong></div>
                                        <div class="confirm-row"><span>⏱ Süre</span><strong>${d.duration} dakika</strong></div>
                                    </div>
                                    <button onclick="location.reload()" class="btn-book" style="margin-top:1.5rem">
                                        Yeni Randevu Al
                                    </button>
                                </div>
                            `;
                            document.querySelector('.booking-container .p-4').innerHTML = html;
                            window.scrollTo({ top: 0, behavior: 'smooth' });
                        } else {
                            showMessage('❌ ' + data.message, 'error');
                        }
                    })
                    .catch(function () {
                        showMessage('❌ Bağlantı hatası. Lütfen tekrar deneyin.', 'error');
                    })
                    .finally(function () {
                        bookBtn.disabled    = false;
                        bookBtn.textContent = '✅ Randevu Al';
                        checkFormValid();
                    });
            });

            // --- Event listener'lar ---

            serviceSelect.addEventListener('change', loadSlots);
            dateInput.addEventListener('change', loadSlots);
            nameInput.addEventListener('input', checkFormValid);
            phoneInput.addEventListener('input', checkFormValid);

            // İlk yükleme
            loadSlots();

        }());
    </script>
</body>
</html>
