<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape(vars('page_title')) ?></title>
    <link href="<?= asset_url('assets/css/general.css') ?>" rel="stylesheet">
    <style>
        body { font-family: system-ui, sans-serif; margin: 0; background: #f4f6f8; color: #222; }
        .wrap { max-width: 720px; margin: 0 auto; padding: 1.5rem; }
        h1 { font-size: 1.35rem; margin: 0 0 0.25rem; }
        .sub { color: #555; font-size: 0.95rem; margin-bottom: 1.25rem; }
        .toolbar { display: flex; flex-wrap: wrap; gap: 0.5rem; align-items: center; margin-bottom: 1rem; }
        .toolbar form { display: flex; flex: 1; min-width: 200px; gap: 0.5rem; }
        input[type="search"] {
            flex: 1; padding: 0.65rem 0.75rem; border: 1px solid #ccc; border-radius: 8px; font-size: 1rem;
        }
        button[type="submit"] {
            padding: 0.65rem 1rem; background: #2d6a4f; color: #fff; border: none; border-radius: 8px;
            cursor: pointer; font-weight: 600;
        }
        button[type="submit"]:hover { background: #1b4332; }
        .links a { margin-right: 1rem; color: #2d6a4f; text-decoration: none; font-size: 0.9rem; }
        .links a:hover { text-decoration: underline; }
        .card {
            background: #fff; border-radius: 10px; padding: 1rem 1.1rem; margin-bottom: 0.65rem;
            box-shadow: 0 1px 3px rgba(0,0,0,.08); display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 0.75rem;
        }
        .card h2 { font-size: 1.05rem; margin: 0 0 0.2rem; }
        .meta { font-size: 0.85rem; color: #666; }
        .cta {
            display: inline-block; padding: 0.5rem 1rem; background: #40916c; color: #fff !important;
            border-radius: 8px; text-decoration: none; font-weight: 600; font-size: 0.9rem;
        }
        .cta:hover { background: #2d6a4f; }
        .empty { text-align: center; padding: 2rem; color: #666; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>Berber ara</h1>
    <p class="sub"><?= html_escape(vars('company_name')) ?> — isim, şehir veya telefon ile arayın; randevu için berberi seçin.</p>

    <div class="toolbar">
        <form method="get" action="<?= site_url('berber-ara') ?>" role="search">
            <input type="search" name="q" value="<?= html_escape(vars('keyword')) ?>" placeholder="Örn. Ahmet, Kadıköy, 05xx…" autocomplete="off">
            <button type="submit">Ara</button>
        </form>
    </div>

    <p class="links">
        <a href="<?= site_url('login') ?>">Berber / yönetici girişi</a>
    </p>

    <?php $providers = vars('providers'); $keyword = vars('keyword'); ?>
    <?php if (empty($providers)): ?>
        <div class="empty">
            <?php if ($keyword !== ''): ?>
                “<?= html_escape($keyword) ?>” için sonuç yok. Başka kelime deneyin veya aramayı temizleyip tüm berberleri listeleyin.
            <?php else: ?>
                Henüz listelenecek berber yok. Yönetim panelinden sağlayıcı (berber) ekleyin.
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach ($providers as $p): ?>
            <?php
            $name = trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
            $city = $p['city'] ?? '';
            $phone = $p['phone_number'] ?? ($p['mobile_number'] ?? '');
            $book = site_url('barber/index') . '?provider=' . (int) $p['id'];
            ?>
            <article class="card">
                <div>
                    <h2><?= html_escape($name !== '' ? $name : 'Berber #' . (int) $p['id']) ?></h2>
                    <div class="meta">
                        <?php if ($city !== ''): ?><?= html_escape($city) ?><?php endif; ?>
                        <?php if ($city !== '' && $phone !== ''): ?> · <?php endif; ?>
                        <?php if ($phone !== ''): ?><?= html_escape($phone) ?><?php endif; ?>
                    </div>
                </div>
                <a class="cta" href="<?= html_escape($book) ?>">Randevu al</a>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
</body>
</html>
