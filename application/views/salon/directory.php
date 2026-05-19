<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= html_escape(vars('page_title')) ?></title>
    <style>
        *, *::before, *::after { box-sizing: border-box; }
        body { font-family: system-ui, sans-serif; margin: 0; background: #f4f6f8; color: #222; }
        .wrap { max-width: 760px; margin: 0 auto; padding: 1.5rem; }
        h1 { font-size: 1.5rem; margin: 0 0 0.25rem; }
        .sub { color: #555; font-size: 0.95rem; margin-bottom: 1.5rem; }

        /* Arama */
        .search-bar { display: flex; gap: 0.5rem; margin-bottom: 1.5rem; }
        .search-bar input {
            flex: 1; padding: 0.7rem 1rem; border: 1px solid #ccc;
            border-radius: 8px; font-size: 1rem;
        }
        .search-bar button {
            padding: 0.7rem 1.25rem; background: #2d6a4f; color: #fff;
            border: none; border-radius: 8px; cursor: pointer; font-weight: 600;
        }
        .search-bar button:hover { background: #1b4332; }

        /* Salon kartı */
        .salon-card {
            background: #fff; border-radius: 12px; padding: 1.1rem 1.25rem;
            margin-bottom: 0.75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08);
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; flex-wrap: wrap;
        }
        .salon-info h2 { font-size: 1.1rem; margin: 0 0 0.2rem; }
        .salon-meta { font-size: 0.85rem; color: #666; display: flex; gap: 0.75rem; flex-wrap: wrap; }
        .salon-meta span::before { margin-right: 0.2rem; }
        .badge {
            display: inline-block; background: #e8f5e9; color: #2d6a4f;
            border-radius: 20px; padding: 0.2rem 0.65rem; font-size: 0.8rem; font-weight: 600;
        }
        .btn-select {
            display: inline-block; padding: 0.55rem 1.1rem; background: #40916c;
            color: #fff; border-radius: 8px; text-decoration: none;
            font-weight: 600; font-size: 0.9rem; white-space: nowrap;
        }
        .btn-select:hover { background: #2d6a4f; }

        /* Boş durum */
        .empty { text-align: center; padding: 3rem 1rem; color: #666; }
        .empty p { margin: 0.5rem 0; }

        /* Alt link */
        .footer-link { text-align: center; margin-top: 1.5rem; font-size: 0.9rem; }
        .footer-link a { color: #2d6a4f; text-decoration: none; }
        .footer-link a:hover { text-decoration: underline; }
    </style>
</head>
<body>
<div class="wrap">
    <h1>✂️ <?= html_escape(vars('company_name')) ?></h1>
    <p class="sub">Salon arayın, berberi seçin ve randevunuzu alın.</p>

    <form class="search-bar" method="get" action="<?= site_url('salon-ara') ?>" role="search">
        <input type="search" name="q" value="<?= html_escape(vars('keyword')) ?>"
               placeholder="Salon adı, şehir veya adres…" autocomplete="off">
        <button type="submit">Ara</button>
    </form>

    <?php $salons = vars('salons'); $keyword = vars('keyword'); ?>

    <?php if (empty($salons)): ?>
        <div class="empty">
            <?php if ($keyword !== ''): ?>
                <p>"<?= html_escape($keyword) ?>" için sonuç bulunamadı.</p>
                <p><a href="<?= site_url() ?>">Tüm salonları listele</a></p>
            <?php else: ?>
                <p>Henüz kayıtlı salon yok.</p>
                <p>Yönetim panelinden salon ekleyebilirsiniz.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <?php foreach ($salons as $salon): ?>
            <article class="salon-card">
                <div class="salon-info">
                    <h2><?= html_escape($salon['name']) ?></h2>
                    <div class="salon-meta">
                        <?php if (!empty($salon['city'])): ?>
                            <span>📍 <?= html_escape($salon['city']) ?></span>
                        <?php endif; ?>
                        <?php if (!empty($salon['phone'])): ?>
                            <span>📞 <?= html_escape($salon['phone']) ?></span>
                        <?php endif; ?>
                        <span class="badge"><?= (int) $salon['provider_count'] ?> berber</span>
                    </div>
                    <?php if (!empty($salon['description'])): ?>
                        <p style="margin: 0.4rem 0 0; font-size: 0.88rem; color: #555;">
                            <?= html_escape($salon['description']) ?>
                        </p>
                    <?php endif; ?>
                </div>
                <a class="btn-select" href="<?= site_url('salon/' . html_escape($salon['slug'])) ?>">
                    Berber Seç →
                </a>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

    <div class="footer-link">
        <a href="<?= site_url('login') ?>">Salon / yönetici girişi</a>
    </div>
</div>
</body>
</html>
