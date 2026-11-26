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
            ['key' => 'identitas_institutionName', 'value' => 'Pemerintah Daerah Daerah Istimewa Yogyakarta', 'type' => 'text'],
            ['key' => 'identitas_logoUrl', 'value' => '', 'type' => 'text'],
            ['key' => 'identitas_faviconUrl', 'value' => '', 'type' => 'text'],

            // Warna Tema
            ['key' => 'warna_primary', 'value' => '#0f2260', 'type' => 'text'],
            ['key' => 'warna_secondary', 'value' => '#2952cc', 'type' => 'text'],
            ['key' => 'warna_textColor', 'value' => '#0f172a', 'type' => 'text'],
            ['key' => 'warna_bgColor', 'value' => '#f8fafc', 'type' => 'text'],

            // Home / Banner
            ['key' => 'banner_isEnabled', 'value' => '1', 'type' => 'text'],
            ['key' => 'banner_title', 'value' => 'Pusat Monitoring dan Informasi Jogja Center', 'type' => 'text'],
            ['key' => 'banner_description', 'value' => 'Pantau perkembangan Daerah Istimewa Yogyakarta dan temukan informasi publik yang akurat, terintegrasi, serta mudah dipahami dalam satu pusat data.', 'type' => 'text'],
            ['key' => 'banner_ctaText', 'value' => 'Lihat Dashboard', 'type' => 'text'],
            ['key' => 'banner_ctaLink', 'value' => '/dashboard', 'type' => 'text'],
            ['key' => 'banner_imageUrl', 'value' => '', 'type' => 'text'],

            // Footer
            ['key' => 'footer_title', 'value' => 'Jogja Center', 'type' => 'text'],
            ['key' => 'footer_description', 'value' => 'Portal data terpadu untuk mendukung transparansi dan layanan publik Daerah Istimewa Yogyakarta.', 'type' => 'text'],
            ['key' => 'footer_address', 'value' => 'Kompleks Kepatihan, Danurejan, Kota Yogyakarta, Daerah Istimewa Yogyakarta 55213', 'type' => 'text'],
            ['key' => 'footer_phone', 'value' => '(0274) 562811', 'type' => 'text'],
            ['key' => 'footer_email', 'value' => 'jogjacenter@jogjaprov.go.id', 'type' => 'text'],
            ['key' => 'footer_copyright', 'value' => '© 2026 Pemerintah Daerah Daerah Istimewa Yogyakarta', 'type' => 'text'],
            ['key' => 'footer_instagram', 'value' => '', 'type' => 'text'],
            ['key' => 'footer_youtube', 'value' => '', 'type' => 'text'],

            // Metadata
            ['key' => 'metadata_metaTitle', 'value' => 'Jogja Center — Portal Data Terpadu DIY', 'type' => 'text'],
            ['key' => 'metadata_metaDescription', 'value' => 'Portal data terpadu Pemerintah Daerah Daerah Istimewa Yogyakarta untuk mengakses dashboard dan informasi publik terkini.', 'type' => 'text'],
            ['key' => 'metadata_keywords', 'value' => 'data jogja, dashboard publik, pemda diy', 'type' => 'text'],
        ];

        foreach ($defaultPreferences as $pref) {
            Preference::firstOrCreate(
                ['key' => $pref['key']],
                ['value' => $pref['value'], 'type' => $pref['type']]
            );
        }
    }
}
