<?php
/**
 * Demo berber verilerini eklemek için script
 */

require_once 'config.php';

try {
    $pdo = new PDO(
        "mysql:host=" . Config::DB_HOST . ";dbname=" . Config::DB_NAME . ";charset=utf8mb4", 
        Config::DB_USERNAME, 
        Config::DB_PASSWORD
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    
    echo "<h2>🔧 Demo Berber Verilerini Ekliyoruz...</h2>";
    
    // 1. Berber rolü kontrol et (Provider = 2)
    $stmt = $pdo->query("SELECT * FROM ea_roles WHERE slug = 'provider'");
    $provider_role = $stmt->fetch();
    
    if (!$provider_role) {
        echo "❌ Provider rolü bulunamadı. Önce Easy!Appointments kurulumunu tamamlayın.<br>";
        exit;
    }
    
    echo "✅ Provider rolü bulundu (ID: {$provider_role['id']})<br>";
    
    // 2. Demo berber ekle
    $stmt = $pdo->prepare("
        INSERT INTO ea_users (first_name, last_name, email, phone_number, id_roles, settings) 
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE 
        first_name = VALUES(first_name),
        last_name = VALUES(last_name)
    ");
    
    $berber_settings = json_encode([
        'username' => 'ahmet_berber',
        'password' => password_hash('123456', PASSWORD_DEFAULT),
        'working_plan' => json_encode([
            'monday' => ['start' => '09:00', 'end' => '18:00', 'breaks' => []],
            'tuesday' => ['start' => '09:00', 'end' => '18:00', 'breaks' => []],
            'wednesday' => ['start' => '09:00', 'end' => '18:00', 'breaks' => []],
            'thursday' => ['start' => '09:00', 'end' => '18:00', 'breaks' => []],
            'friday' => ['start' => '09:00', 'end' => '18:00', 'breaks' => []],
            'saturday' => ['start' => '09:00', 'end' => '16:00', 'breaks' => []],
            'sunday' => null
        ])
    ]);
    
    $stmt->execute([
        'Ahmet', 
        'Berber', 
        'ahmet@berber.com', 
        '0555 123 45 67', 
        $provider_role['id'],
        $berber_settings
    ]);
    
    $berber_id = $pdo->lastInsertId() ?: $pdo->query("SELECT id FROM ea_users WHERE email = 'ahmet@berber.com'")->fetchColumn();
    echo "✅ Demo berber eklendi (ID: $berber_id)<br>";
    
    // 3. Hizmet kategorisi ekle
    $stmt = $pdo->prepare("
        INSERT INTO ea_service_categories (name, description) 
        VALUES (?, ?)
        ON DUPLICATE KEY UPDATE name = VALUES(name)
    ");
    $stmt->execute(['Berber Hizmetleri', 'Genel berber hizmetleri']);
    $category_id = $pdo->lastInsertId() ?: $pdo->query("SELECT id FROM ea_service_categories WHERE name = 'Berber Hizmetleri'")->fetchColumn();
    echo "✅ Hizmet kategorisi eklendi (ID: $category_id)<br>";
    
    // 4. Demo hizmetler ekle
    $services = [
        ['Saç Kesimi', 30, 50.00, 'Profesyonel saç kesimi'],
        ['Sakal Tıraşı', 20, 30.00, 'Geleneksel sakal tıraşı'],
        ['Saç + Sakal', 45, 70.00, 'Saç kesimi ve sakal tıraşı paketi']
    ];
    
    foreach ($services as $service) {
        $stmt = $pdo->prepare("
            INSERT INTO ea_services (name, duration, price, currency, description, id_service_categories) 
            VALUES (?, ?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE 
            duration = VALUES(duration),
            price = VALUES(price)
        ");
        $stmt->execute([
            $service[0], 
            $service[1], 
            $service[2], 
            'TL', 
            $service[3], 
            $category_id
        ]);
        
        $service_id = $pdo->lastInsertId() ?: $pdo->query("SELECT id FROM ea_services WHERE name = '{$service[0]}'")->fetchColumn();
        
        // Berber-hizmet ilişkisi
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO ea_services_providers (id_users, id_services) 
            VALUES (?, ?)
        ");
        $stmt->execute([$berber_id, $service_id]);
        
        echo "✅ Hizmet eklendi: {$service[0]} (ID: $service_id)<br>";
    }
    
    // 5. Demo randevular ekle (bugün için)
    $today = date('Y-m-d');
    $service_id = $pdo->query("SELECT id FROM ea_services WHERE name = 'Saç Kesimi'")->fetchColumn();
    
    $demo_appointments = [
        ['12:00:00', '12:30:00', 'Mehmet Yılmaz', '0555 111 22 33'],
        ['13:00:00', '13:30:00', 'Ali Kaya', '0555 444 55 66'],
        ['18:00:00', '18:30:00', 'Emre Demir', '0555 777 88 99']
    ];
    
    foreach ($demo_appointments as $apt) {
        // Müşteri ekle
        $stmt = $pdo->prepare("
            INSERT INTO ea_users (first_name, last_name, email, phone_number, id_roles) 
            VALUES (?, ?, ?, ?, ?)
            ON DUPLICATE KEY UPDATE phone_number = VALUES(phone_number)
        ");
        $customer_role_id = $pdo->query("SELECT id FROM ea_roles WHERE slug = 'customer'")->fetchColumn();
        $names = explode(' ', $apt[2]);
        $email = strtolower($names[0]) . '@example.com';
        
        $stmt->execute([$names[0], $names[1], $email, $apt[3], $customer_role_id]);
        $customer_id = $pdo->lastInsertId() ?: $pdo->query("SELECT id FROM ea_users WHERE email = '$email'")->fetchColumn();
        
        // Randevu ekle
        $stmt = $pdo->prepare("
            INSERT IGNORE INTO ea_appointments 
            (start_datetime, end_datetime, notes, hash, is_unavailability, id_users_provider, id_users_customer, id_services) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $today . ' ' . $apt[0],
            $today . ' ' . $apt[1],
            'Demo randevu',
            md5(uniqid()),
            0,
            $berber_id,
            $customer_id,
            $service_id
        ]);
        
        echo "✅ Demo randevu eklendi: {$apt[2]} - {$apt[0]}<br>";
    }
    
    echo "<br><h3>🎉 Demo veriler başarıyla eklendi!</h3>";
    echo "<p><strong>Test için:</strong></p>";
    echo "<ul>";
    echo "<li><a href='index.php/barber'>Berber Randevu Sistemi</a></li>";
    echo "<li><a href='index.php/backend'>Admin Panel</a> (Easy!Appointments kurulumunda oluşturduğunuz kullanıcı ile)</li>";
    echo "</ul>";
    
} catch (PDOException $e) {
    echo "❌ Veritabanı hatası: " . $e->getMessage() . "<br>";
    echo "Lütfen önce Easy!Appointments kurulumunu tamamlayın: <a href='index.php/installation'>Kurulum</a>";
}
?>