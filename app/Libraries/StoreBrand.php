<?php

namespace App\Libraries;

final class StoreBrand
{
    public static function name(array $settings): string
    {
        $name = trim((string) ($settings['company'] ?? ''));

        return $name === '' ? 'OSPOS' : $name;
    }

    public static function description(): string
    {
        return trim((string) getenv('POS_BRAND_DESCRIPTION'));
    }

    public static function image(array $settings, bool $banner = false): string
    {
        // The optional artwork stays on the store computer.
        $file = WRITEPATH . 'branding/' . ($banner ? 'banner.webp' : 'mark.webp');
        if (is_file($file) && is_readable($file) && filesize($file) <= 2097152) {
            $image = file_get_contents($file);
            if (is_string($image) && str_starts_with($image, 'RIFF') && substr($image, 8, 4) === 'WEBP') {
                return 'data:image/webp;base64,' . base64_encode($image);
            }
        }

        $logo = (string) ($settings['company_logo'] ?? '');
        if (
            preg_match('/\A[^\/\\\\\x00-\x1F]+\.(?:png|jpe?g|gif|webp)\z/i', $logo) === 1
            && is_file(FCPATH . 'uploads/' . $logo)
        ) {
            return base_url('uploads/' . rawurlencode($logo));
        }

        return base_url('images/logo.png');
    }

    public static function icon(string $module): string
    {
        return [
            'sales' => 'shopping-cart',
            'receivings' => 'import',
            'items' => 'barcode',
            'item_kits' => 'th-large',
            'suppliers' => 'briefcase',
            'customers' => 'user',
            'employees' => 'user',
            'reports' => 'stats',
            'office' => 'cog',
            'giftcards' => 'gift',
            'messages' => 'envelope',
            'cashups' => 'lock',
            'expenses' => 'list-alt',
            'account_ledger' => 'book',
            'taxes' => 'usd',
        ][$module] ?? 'th';
    }

    public static function receipt(array $settings): void
    {
        $name = self::name($settings);
        $description = self::description();
        ?>
        <style>
        .ps-slip .dh-lockup{display:flex;align-items:center;justify-content:center;gap:2.4mm;direction:rtl;margin:0 auto .45mm;line-height:1.18}
        .ps-slip .ps-brand .dh-pot{display:block;width:11.5mm;height:11.5mm;max-width:none;max-height:none;margin:0;flex:none;object-fit:contain}
        .ps-slip .dh-type{display:flex;flex-direction:column;align-items:center;gap:.3mm}
        .ps-slip .dh-type .ps-name{font-size:1.42em;line-height:1.13;font-weight:800}
        .ps-slip .dh-type .dh-line{font-size:.9em;line-height:1.28;font-weight:bold}
        .ps-slip[data-size="58"] .dh-lockup{gap:1.7mm}
        .ps-slip[data-size="58"] .ps-brand .dh-pot{width:9.5mm;height:9.5mm}
        .ps-slip .ps-brand .dh-banner{display:none}
        .ps-slip[data-size="A4"] .ps-brand .dh-banner{display:block;width:68mm;max-width:100%;height:auto;max-height:28mm;object-fit:contain;margin:0 auto 2mm}
        .ps-slip[data-size="A4"] .ps-brand .dh-pot{display:none}
        @media screen{.ps-slip .dh-type{color:#502716}.ps-slip .dh-type .dh-line{color:#865016}}
        </style>
        <img class="dh-banner" src="<?= esc(self::image($settings, true), 'attr') ?>" alt="">
        <div class="dh-lockup" dir="rtl">
            <img class="dh-pot" src="<?= esc(self::image($settings), 'attr') ?>" width="44" height="44" alt="">
            <div class="dh-type">
                <strong class="ps-name"><?= esc($name) ?></strong>
                <?php if ($description !== ''): ?>
                    <span class="dh-line"><?= esc($description) ?></span>
                <?php endif ?>
            </div>
        </div>
        <?php
    }
}
