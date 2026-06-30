<?php
/**
 * Demo verilerini eklemek için script.
 *
 * Kullanım: Tarayıcıdan https://siteniz.com/add_demo_data.php adresine git.
 * Kurulum tamamlandıktan SONRA çalıştır.
 * Güvenlik için işlem bittikten sonra bu dosyayı sil veya yeniden adlandır.
 */

// ---- Yapılandırma ----
define('BASEPATH', true); // CI güvenlik kontrolünü atla
require_once __DIR__ . '/config.php';

if (!Config::DEBUG_MODE) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Erişim reddedildi. Demo veri yükleyici yalnızca geliştirme modunda (DEBUG_MODE = true) çalışır.');
}

require_once __DIR__ . '/application/config/app.php';

try {
    $dsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        Config::DB_HOST,
        defined('Config::DB_PORT') ? Config::DB_PORT : '3306',
        Config::DB_NAME
    );

    $pdo = new PDO($dsn, Config::DB_USERNAME, Config::DB_PASSWORD, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);

    $prefix = defined('Config::DB_PREFIX') ? Config::DB_PREFIX : 'ea_';

    echo '<!DOCTYPE html><html lang="tr"><head><meta charset="UTF-8">
          <title>Demo Veri Yükleyici</title>
          <style>
            body{font-family:system-ui,sans-serif;max-width:700px;margin:2rem auto;padding:1rem;background:#f4f6f8}
            h2{color:#2d6a4f} .ok{color:#2d6a4f} .err{color:#c0392b}
            .box{background:#fff;border-radius:10px;padding:1.2rem 1.5rem;box-shadow:0 1px 4px rgba(0,0,0,.1);margin-bottom:1rem}
            a{color:#2d6a4f;font-weight:600}
          </style></head><body>';

    echo '<div class="box"><h2>🔧 Demo Veriler Yükleniyor…</h2>';

    // ------------------------------------------------------------------ //
    // 1. Roller
    // ------------------------------------------------------------------ //
    $provider_role  = $pdo->query("SELECT * FROM {$prefix}roles WHERE slug = 'provider'")->fetch();
    $customer_role  = $pdo->query("SELECT * FROM {$prefix}roles WHERE slug = 'customer'")->fetch();

    if (!$provider_role || !$customer_role) {
        echo '<p class="err">❌ Roller bulunamadı. Önce Easy!Appointments kurulumunu tamamlayın: <a href="index.php/installation">Kurulum</a></p>';
        echo '</div></body></html>';
        exit;
    }

    echo '<p class="ok">✅ Roller doğrulandı.</p>';

    // ------------------------------------------------------------------ //
    // 2. Hizmet kategorisi
    // ------------------------------------------------------------------ //
    $cat = $pdo->query("SELECT id FROM {$prefix}service_categories WHERE name = 'Berber Hizmetleri'")->fetch();

    if (!$cat) {
        $pdo->prepare("INSERT INTO {$prefix}service_categories (name, description) VALUES (?, ?)")
            ->execute(['Berber Hizmetleri', 'Genel berber ve kuaför hizmetleri']);
        $cat_id = (int) $pdo->lastInsertId();
    } else {
        $cat_id = (int) $cat['id'];
    }

    echo '<p class="ok">✅ Hizmet kategorisi hazır (ID: ' . $cat_id . ').</p>';

    // ------------------------------------------------------------------ //
    // 3. Hizmetler
    // ------------------------------------------------------------------ //
    $service_defs = [
        ['Saç Kesimi',        30, 150.00, 'Profesyonel saç kesimi ve şekillendirme.'],
        ['Sakal Tıraşı',      20, 100.00, 'Geleneksel ustura ile sakal tıraşı.'],
        ['Saç + Sakal Paketi', 45, 220.00, 'Saç kesimi ve sakal tıraşı kombo paketi.'],
        ['Çocuk Saç Kesimi',  20,  80.00, '12 yaş altı çocuklar için saç kesimi.'],
        ['Saç Boyama',        60, 300.00, 'Profesyonel saç boyama hizmeti.'],
    ];

    $service_ids = [];

    foreach ($service_defs as $sd) {
        $row = $pdo->prepare("SELECT id FROM {$prefix}services WHERE name = ?")->execute([$sd[0]])
            ? $pdo->query("SELECT id FROM {$prefix}services WHERE name = " . $pdo->quote($sd[0]))->fetch()
            : null;

        if (!$row) {
            $pdo->prepare("
                INSERT INTO {$prefix}services (name, duration, price, currency, description, id_service_categories)
                VALUES (?, ?, ?, 'TL', ?, ?)
            ")->execute([$sd[0], $sd[1], $sd[2], $sd[3], $cat_id]);
            $service_ids[$sd[0]] = (int) $pdo->lastInsertId();
        } else {
            $service_ids[$sd[0]] = (int) $row['id'];
        }
    }

    echo '<p class="ok">✅ ' . count($service_ids) . ' hizmet hazır.</p>';

    // ------------------------------------------------------------------ //
    // 4. Çalışma planı yardımcısı
    // ------------------------------------------------------------------ //
    function working_plan(string $start, string $end, array $closed_days = ['sunday']): string
    {
        $days = ['monday','tuesday','wednesday','thursday','friday','saturday','sunday'];
        $plan = [];
        foreach ($days as $day) {
            if (in_array($day, $closed_days, true)) {
                $plan[$day] = null;
            } else {
                $plan[$day] = [
                    'start'  => $start,
                    'end'    => $end,
                    'breaks' => [['start' => '13:00', 'end' => '14:00']],
                ];
            }
        }
        return json_encode($plan);
    }

    // ------------------------------------------------------------------ //
    // 5. Salonlar
    // ------------------------------------------------------------------ //
    $salons_data = [
        [
            'name'        => 'Kuaför Mehmet',
            'slug'        => 'kuafor-mehmet',
            'phone'       => '0212 555 10 20',
            'address'     => 'Bağcılar Cad. No:14',
            'city'        => 'İstanbul',
            'description' => 'İstanbul Bağcılar\'da 15 yıllık deneyimli kuaför.',
        ],
        [
            'name'        => 'Mehmet Işık Kuaför Salonu',
            'slug'        => 'mehmet-isik-kuafor',
            'phone'       => '0312 444 20 30',
            'address'     => 'Kızılay Mah. Atatürk Blv. No:88',
            'city'        => 'Ankara',
            'description' => 'Ankara Kızılay\'ın köklü kuaför salonlarından.',
        ],
        [
            'name'        => 'Barber House',
            'slug'        => 'barber-house',
            'phone'       => '0232 333 40 50',
            'address'     => 'Alsancak Mah. Kıbrıs Şehitleri Cad. No:5',
            'city'        => 'İzmir',
            'description' => 'Modern erkek kuaförü ve sakal bakım merkezi.',
        ],
        [
            'name'        => 'Elit Kuaför & Güzellik',
            'slug'        => 'elit-kuafor',
            'phone'       => '0322 222 60 70',
            'address'     => 'Çukurova Mah. Turhan Cemal Beriker Blv. No:42',
            'city'        => 'Adana',
            'description' => 'Kadın ve erkek kuaför hizmetleri.',
        ],
    ];

    $salon_ids = [];

    foreach ($salons_data as $sd) {
        $row = $pdo->query("SELECT id FROM {$prefix}salons WHERE slug = " . $pdo->quote($sd['slug']))->fetch();

        if (!$row) {
            $now = date('Y-m-d H:i:s');
            $pdo->prepare("
                INSERT INTO {$prefix}salons (name, slug, phone, address, city, description, is_active, create_datetime, update_datetime)
                VALUES (?, ?, ?, ?, ?, ?, 1, ?, ?)
            ")->execute([
                $sd['name'], $sd['slug'], $sd['phone'],
                $sd['address'], $sd['city'], $sd['description'],
                $now, $now,
            ]);
            $salon_ids[$sd['slug']] = (int) $pdo->lastInsertId();
        } else {
            $salon_ids[$sd['slug']] = (int) $row['id'];
        }

        echo '<p class="ok">✅ Salon: <strong>' . htmlspecialchars($sd['name']) . '</strong> (ID: ' . $salon_ids[$sd['slug']] . ')</p>';
    }

    // ------------------------------------------------------------------ //
    // 6. Berberler (provider)
    // ------------------------------------------------------------------ //
    $providers_data = [
        // Kuaför Mehmet salonu
        [
            'salon'        => 'kuafor-mehmet',
            'first_name'   => 'Mehmet',
            'last_name'    => 'Yıldız',
            'email'        => 'mehmet.yildiz@kuafor-mehmet.com',
            'phone_number' => '0532 100 11 22',
            'notes'        => 'Saç kesimi ve sakal uzmanı.',
            'username'     => 'mehmet_yildiz',
            'services'     => ['Saç Kesimi', 'Sakal Tıraşı', 'Saç + Sakal Paketi', 'Çocuk Saç Kesimi'],
            'work_start'   => '09:00',
            'work_end'     => '18:00',
            'closed'       => ['sunday'],
        ],
        [
            'salon'        => 'kuafor-mehmet',
            'first_name'   => 'Emre',
            'last_name'    => 'Çelik',
            'email'        => 'emre.celik@kuafor-mehmet.com',
            'phone_number' => '0533 200 33 44',
            'notes'        => 'Saç boyama ve şekillendirme uzmanı.',
            'username'     => 'emre_celik',
            'services'     => ['Saç Kesimi', 'Saç Boyama'],
            'work_start'   => '10:00',
            'work_end'     => '19:00',
            'closed'       => ['sunday', 'monday'],
        ],

        // Mehmet Işık Kuaför Salonu
        [
            'salon'        => 'mehmet-isik-kuafor',
            'first_name'   => 'Mehmet',
            'last_name'    => 'Işık',
            'email'        => 'mehmet.isik@mehmetisik.com',
            'phone_number' => '0534 300 55 66',
            'notes'        => 'Sahibi ve baş berber.',
            'username'     => 'mehmet_isik',
            'services'     => ['Saç Kesimi', 'Sakal Tıraşı', 'Saç + Sakal Paketi'],
            'work_start'   => '08:30',
            'work_end'     => '17:30',
            'closed'       => ['sunday'],
        ],
        [
            'salon'        => 'mehmet-isik-kuafor',
            'first_name'   => 'Burak',
            'last_name'    => 'Arslan',
            'email'        => 'burak.arslan@mehmetisik.com',
            'phone_number' => '0535 400 77 88',
            'notes'        => 'Çocuk saç kesimi uzmanı.',
            'username'     => 'burak_arslan',
            'services'     => ['Saç Kesimi', 'Çocuk Saç Kesimi'],
            'work_start'   => '09:00',
            'work_end'     => '18:00',
            'closed'       => ['sunday', 'saturday'],
        ],

        // Barber House
        [
            'salon'        => 'barber-house',
            'first_name'   => 'Kerem',
            'last_name'    => 'Doğan',
            'email'        => 'kerem.dogan@barberhouse.com',
            'phone_number' => '0536 500 99 00',
            'notes'        => 'Modern erkek kuaförü uzmanı.',
            'username'     => 'kerem_dogan',
            'services'     => ['Saç Kesimi', 'Sakal Tıraşı', 'Saç + Sakal Paketi'],
            'work_start'   => '10:00',
            'work_end'     => '20:00',
            'closed'       => ['sunday'],
        ],

        // Elit Kuaför
        [
            'salon'        => 'elit-kuafor',
            'first_name'   => 'Ayşe',
            'last_name'    => 'Kaya',
            'email'        => 'ayse.kaya@elitkuafor.com',
            'phone_number' => '0537 600 12 34',
            'notes'        => 'Kadın saç kesimi ve boyama uzmanı.',
            'username'     => 'ayse_kaya',
            'services'     => ['Saç Kesimi', 'Saç Boyama'],
            'work_start'   => '09:00',
            'work_end'     => '18:00',
            'closed'       => ['sunday'],
        ],
    ];

    foreach ($providers_data as $pd) {
        // Kullanıcı var mı?
        $existing = $pdo->query("SELECT id FROM {$prefix}users WHERE email = " . $pdo->quote($pd['email']))->fetch();

        if (!$existing) {
            $pdo->prepare("
                INSERT INTO {$prefix}users
                    (first_name, last_name, email, phone_number, notes, id_roles, id_salon, is_private, create_datetime, update_datetime)
                VALUES (?, ?, ?, ?, ?, ?, ?, 0, NOW(), NOW())
            ")->execute([
                $pd['first_name'],
                $pd['last_name'],
                $pd['email'],
                $pd['phone_number'],
                $pd['notes'],
                (int) $provider_role['id'],
                $salon_ids[$pd['salon']],
            ]);
            $provider_id = (int) $pdo->lastInsertId();
        } else {
            $provider_id = (int) $existing['id'];
            // Salon bağlantısını güncelle
            $pdo->prepare("UPDATE {$prefix}users SET id_salon = ? WHERE id = ?")
                ->execute([$salon_ids[$pd['salon']], $provider_id]);
        }

        // user_settings
        $has_settings = $pdo->query("SELECT id_users FROM {$prefix}user_settings WHERE id_users = $provider_id")->fetch();
        $wp = working_plan($pd['work_start'], $pd['work_end'], $pd['closed']);

        if (!$has_settings) {
            $pdo->prepare("
                INSERT INTO {$prefix}user_settings
                    (id_users, username, password, salt, working_plan, notifications, google_sync, sync_past_days, sync_future_days)
                VALUES (?, ?, ?, '', ?, 0, 0, 5, 5)
            ")->execute([
                $provider_id,
                $pd['username'],
                password_hash('berber123', PASSWORD_DEFAULT),
                $wp,
            ]);
        } else {
            $pdo->prepare("UPDATE {$prefix}user_settings SET working_plan = ? WHERE id_users = ?")
                ->execute([$wp, $provider_id]);
        }

        // Hizmet bağlantıları
        foreach ($pd['services'] as $svc_name) {
            if (!isset($service_ids[$svc_name])) continue;
            $svc_id = $service_ids[$svc_name];

            $link = $pdo->query("
                SELECT 1 FROM {$prefix}services_providers
                WHERE id_users = $provider_id AND id_services = $svc_id
            ")->fetch();

            if (!$link) {
                $pdo->prepare("INSERT INTO {$prefix}services_providers (id_users, id_services) VALUES (?, ?)")
                    ->execute([$provider_id, $svc_id]);
            }
        }

        echo '<p class="ok">✅ Berber: <strong>'
            . htmlspecialchars($pd['first_name'] . ' ' . $pd['last_name'])
            . '</strong> → ' . htmlspecialchars($salons_data[array_search($pd['salon'], array_column($salons_data, 'slug'))]['name'])
            . ' (ID: ' . $provider_id . ')</p>';
    }

    // ------------------------------------------------------------------ //
    // 7. Demo müşteri + randevular
    // ------------------------------------------------------------------ //
    $demo_customers = [
        ['Ali',    'Vural',  'ali.vural@example.com',  '0541 111 22 33'],
        ['Hasan',  'Şahin',  'hasan.sahin@example.com','0542 444 55 66'],
        ['Fatma',  'Demir',  'fatma.demir@example.com','0543 777 88 99'],
    ];

    $customer_ids = [];

    foreach ($demo_customers as $c) {
        $row = $pdo->query("SELECT id FROM {$prefix}users WHERE email = " . $pdo->quote($c[2]))->fetch();
        if (!$row) {
            $pdo->prepare("
                INSERT INTO {$prefix}users (first_name, last_name, email, phone_number, id_roles, is_private, create_datetime, update_datetime)
                VALUES (?, ?, ?, ?, ?, 0, NOW(), NOW())
            ")->execute([$c[0], $c[1], $c[2], $c[3], (int) $customer_role['id']]);
            $customer_ids[] = (int) $pdo->lastInsertId();
        } else {
            $customer_ids[] = (int) $row['id'];
        }
    }

    echo '<p class="ok">✅ ' . count($customer_ids) . ' demo müşteri hazır.</p>';

    // İlk salonun ilk berberi için bugün 3 randevu
    $first_provider = $pdo->query("
        SELECT u.id FROM {$prefix}users u
        WHERE u.id_salon = " . $salon_ids['kuafor-mehmet'] . "
          AND u.id_roles = " . (int) $provider_role['id'] . "
        ORDER BY u.id ASC LIMIT 1
    ")->fetch();

    $sac_id = $service_ids['Saç Kesimi'];

    if ($first_provider && !empty($customer_ids)) {
        $pid   = (int) $first_provider['id'];
        $today = date('Y-m-d');

        $slots = [
            ['10:00', '10:30'],
            ['11:00', '11:30'],
            ['15:00', '15:30'],
        ];

        foreach ($slots as $i => $slot) {
            $start = $today . ' ' . $slot[0] . ':00';
            $end   = $today . ' ' . $slot[1] . ':00';
            $cid   = $customer_ids[$i % count($customer_ids)];

            $exists = $pdo->query("
                SELECT 1 FROM {$prefix}appointments
                WHERE id_users_provider = $pid AND start_datetime = " . $pdo->quote($start)
            )->fetch();

            if (!$exists) {
                $pdo->prepare("
                    INSERT INTO {$prefix}appointments
                        (start_datetime, end_datetime, notes, hash, is_unavailability,
                         id_users_provider, id_users_customer, id_services, book_datetime)
                    VALUES (?, ?, 'Demo randevu', ?, 0, ?, ?, ?, NOW())
                ")->execute([$start, $end, md5(uniqid('', true)), $pid, $cid, $sac_id]);
            }
        }

        echo '<p class="ok">✅ Demo randevular eklendi (bugün 10:00, 11:00, 15:00).</p>';
    }

    // ------------------------------------------------------------------ //
    // 8. Özet
    // ------------------------------------------------------------------ //
    echo '</div>';
    echo '<div class="box">';
    echo '<h2>🎉 Demo veriler başarıyla yüklendi!</h2>';
    echo '<p><strong>Eklenen salonlar:</strong></p><ul>';
    foreach ($salons_data as $sd) {
        echo '<li>' . htmlspecialchars($sd['name']) . ' — ' . htmlspecialchars($sd['city']) . '</li>';
    }
    echo '</ul>';
    echo '<p><strong>Test için:</strong></p><ul>';
    echo '<li><a href="index.php">Ana Sayfa — Salon Listesi</a></li>';
    echo '<li><a href="index.php?q=mehmet">Arama: "mehmet"</a></li>';
    echo '<li><a href="index.php/salon/kuafor-mehmet">Kuaför Mehmet Salonu</a></li>';
    echo '<li><a href="index.php/backend">Admin Panel</a></li>';
    echo '</ul>';
    echo '<p style="color:#c0392b;font-size:0.9rem;">⚠️ Güvenlik: İşlem bittikten sonra bu dosyayı silin veya yeniden adlandırın.</p>';
    echo '</div></body></html>';

} catch (PDOException $e) {
    echo '<p style="color:red">❌ Veritabanı hatası: ' . htmlspecialchars($e->getMessage()) . '</p>';
    echo '<p>Önce kurulumu tamamlayın: <a href="index.php/installation">Kurulum</a></p>';
    echo '</body></html>';
}
