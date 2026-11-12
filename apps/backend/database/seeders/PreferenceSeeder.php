<?php

namespace Database\Seeders;

use App\Models\Preference;
use Illuminate\Database\Seeder;

class PreferenceSeeder extends Seeder
{
    public function run(): void
    {
        $defaultPreferences = [
            // Identitas
            ['key' => 'identitas_appName', 'value' => 'Jogja Center', 'type' => 'text'],
            ['key' => 'identitas_logoUrl', 'value' => '', 'type' => 'text'],
            ['key' => 'identitas_faviconUrl', 'value' => '', 'type' => 'text'],

            // Warna Tema
            ['key' => 'warna_primary', 'value' => '#2952cc', 'type' => 'text'],
            ['key' => 'warna_secondary', 'value' => '#0f2260', 'type' => 'text'],
            ['key' => 'warna_textColor', 'value' => '#0f172a', 'type' => 'text'],
            ['key' => 'warna_bgColor', 'value' => '#f8fafc', 'type' => 'text'],

            // Home / Banner
            ['key' => 'banner_title', 'value' => 'Pusat Monitoring dan Informasi Jogja Center', 'type' => 'text'],
            ['key' => 'banner_description', 'value' => 'Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.', 'type' => 'text'],
            ['key' => 'banner_ctaText', 'value' => 'Lihat Dashboard', 'type' => 'text'],
            ['key' => 'banner_imageUrl', 'value' => '', 'type' => 'text'],

            // Footer
            ['key' => 'footer_title', 'value' => 'Pemerintah Daerah Istimewa Yogyakarta', 'type' => 'text'],
            ['key' => 'footer_description', 'value' => 'Pusat data dan pemantauan informasi terpadu terintegrasi untuk pimpinan dan masyarakat Daerah Istimewa Yogyakarta.', 'type' => 'text'],
            ['key' => 'footer_address', 'value' => 'Kompleks Kepatihan, Danurejan, Yogyakarta 55213', 'type' => 'text'],
            ['key' => 'footer_phone', 'value' => '(0274) 562811', 'type' => 'text'],
            ['key' => 'footer_email', 'value' => 'diskominfo@jogjaprov.go.id', 'type' => 'text'],
            ['key' => 'footer_copyright', 'value' => '© 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta. Seluruh hak cipta dilindungi undang-undang.', 'type' => 'text'],

            // Metadata
            ['key' => 'metadata_metaTitle', 'value' => 'Jogja Center - Portal Monitoring Terpadu DIY', 'type' => 'text'],
            ['key' => 'metadata_metaDescription', 'value' => 'Pusat integrasi visualisasi data dan monitoring dashboard Organisasi Perangkat Daerah se-DIY.', 'type' => 'text'],
            ['key' => 'metadata_keywords', 'value' => 'jogja center, dashboard monitoring, satu data yogyakarta, opd diy, open data', 'type' => 'text'],
        ];

        foreach ($defaultPreferences as $pref) {
            Preference::firstOrCreate(
                ['key' => $pref['key']],
                ['value' => $pref['value'], 'type' => $pref['type']]
            );
        }
    }
}
