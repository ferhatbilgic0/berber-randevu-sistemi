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

        /* Geri butonu */
        .back { display: inline-flex; align-items: center; gap: 0.4rem; color: #2d6a4f;
                text-decoration: none; font-size: 0.9rem; margin-bottom: 1.25rem; }
        .back:hover { text-decoration: underline; }

        /* Salon başlık */
        .salon-header { margin-bottom: 1.5rem; }
        .salon-header h1 { font-size: 1.5rem; margin: 0 0 0.3rem; }
        .salon-meta { font-size: 0.9rem; color: #555; display: flex; gap: 1rem; flex-wrap: wrap; }

        /* Berber kartı */
        .provider-card {
            background: #fff; border-radius: 12px; padding: 1.1rem 1.25rem;
            margin-bottom: 0.75rem; box-shadow: 0 1px 4px rgba(0,0,0,.08);
            display: flex; align-items: center; justify-content: space-between;
            gap: 1rem; flex-wrap: wrap;
        }
        .provider-avatar {
            width: 48px; height: 48px; border-radius: 50%;
            background: linear-gradient(135deg, #40916c, #2d6a4f);
            display: flex; align-items: center; justify-content: center;
            color: #fff; font-size: 1.2rem; font-weight: 700; flex-shrink: 0;
        }
        .provider-info { flex: 1; }
        .provider-info h2 { font-size: 1.05rem; margin: 0 0 0.2rem; }
        .provider-meta { font-size: 0.85rem; color: #666; }
        .btn-book {
            display: inline-block; padding: 0.55rem 1.1rem; background: #40916c;
            color: #fff; border-radius: 8px; text-decoration: none;
            font-weight: 600; font-size: 0.9rem; white-space: nowrap;
        }
        .btn-book:hover { background: #2d6a4f; }

        /* Boş durum */
        .empty { text-align: center; padding: 3rem 1rem; color: #666; }
    </style>
</head>
<body>
<div class="wrap">

    <a class="back" href="<?= site_url() ?>">← Salonlara dön</a>

    <?php $salon = vars('salon'); $providers = vars('providers'); ?>

    <div class="salon-header">
        <h1>✂️ <?= html_escape($salon['name']) ?></h1>
        <div class="salon-meta">
            <?php if (!empty($salon['city'])): ?>
                <span>📍 <?= html_escape($salon['city']) ?></span>
            <?php endif; ?>
            <?php if (!empty($salon['phone'])): ?>
                <span>📞 <?= html_escape($salon['phone']) ?></span>
            <?php endif; ?>
            <?php if (!empty($salon['address'])): ?>
                <span>🏠 <?= html_escape($salon['address']) ?></span>
            <?php endif; ?>
        </div>
        <?php if (!empty($salon['description'])): ?>
            <p style="margin: 0.6rem 0 0; color: #555; font-size: 0.95rem;">
                <?= html_escape($salon['description']) ?>
            </p>
        <?php endif; ?>
    </div>

    <p style="font-weight:600; margin-bottom:0.75rem;">Berber seçin:</p>

    <?php if (empty($providers)): ?>
        <div class="empty">
            <p>Bu salonda henüz aktif berber bulunmuyor.</p>
        </div>
    <?php else: ?>
        <?php foreach ($providers as $p): ?>
            <?php
            $name    = trim(($p['first_name'] ?? '') . ' ' . ($p['last_name'] ?? ''));
            $initial = mb_strtoupper(mb_substr($p['first_name'] ?? '?', 0, 1, 'UTF-8'), 'UTF-8');
            $book    = site_url('barber/index') . '?provider=' . (int) $p['id'];
            ?>
            <article class="provider-card">
                <div class="provider-avatar"><?= html_escape($initial) ?></div>
                <div class="provider-info">
                    <h2><?= html_escape($name) ?></h2>
                    <?php if (!empty($p['phone_number'])): ?>
                        <div class="provider-meta">📞 <?= html_escape($p['phone_number']) ?></div>
                    <?php endif; ?>
                    <?php if (!empty($p['notes'])): ?>
                        <div class="provider-meta" style="margin-top:0.2rem;">
                            <?= html_escape($p['notes']) ?>
                        </div>
                    <?php endif; ?>
                </div>
                <a class="btn-book" href="<?= html_escape($book) ?>">Randevu Al</a>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>

</div>
</body>
</html>
