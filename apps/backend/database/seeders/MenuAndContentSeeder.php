<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\MenuContent;
use Illuminate\Database\Seeder;

class MenuAndContentSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'name' => 'Pariwisata',
                'description' => 'Data destinasi, kunjungan wisatawan, dan perkembangan pariwisata Daerah Istimewa Yogyakarta.',
                'visibility' => 'public',
                'dashboards' => [
                    [
                        'name' => 'Kunjungan Wisatawan Bulanan',
                        'description' => 'Pantau tren kunjungan wisatawan domestik dan mancanegara serta lama tinggal di DIY.',
                        'visibility' => 'public',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000001',
                    ],
                    [
                        'name' => 'Pendapatan Retribusi Wisata',
                        'description' => 'Monitoring realisasi pendapatan retribusi destinasi wisata kota dan kabupaten.',
                        'visibility' => 'private',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000002',
                    ],
                ],
            ],
            [
                'name' => 'Kesehatan',
                'description' => 'Data layanan kesehatan, fasilitas medis, dan kondisi kesehatan masyarakat Kota Yogyakarta.',
                'visibility' => 'public',
                'dashboards' => [
                    [
                        'name' => 'Sebaran Fasilitas Kesehatan',
                        'description' => 'Peta sebaran rumah sakit, puskesmas, dan ketersediaan tempat tidur rawat inap.',
                        'visibility' => 'public',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000003',
                    ],
                    [
                        'name' => 'Stok Farmasi & Obat',
                        'description' => 'Laporan ketersediaan obat esensial dan vaksin di instalasi farmasi pemerintah.',
                        'visibility' => 'private',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000004',
                    ],
                ],
            ],
            [
                'name' => 'Pendidikan',
                'description' => 'Data fasilitas pendidikan, peserta didik, guru, dan capaian pendidikan daerah.',
                'visibility' => 'public',
                'dashboards' => [
                    [
                        'name' => 'Indikator Pendidikan Dasar',
                        'description' => 'Angka partisipasi murni, rasio guru-murid, dan mutu kelulusan sekolah dasar dan menengah.',
                        'visibility' => 'public',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000005',
                    ],
                ],
            ],
            [
                'name' => 'Ekonomi',
                'description' => 'Data pertumbuhan ekonomi, inflasi daerah, investasi, dan ketenagakerjaan Kota Yogyakarta.',
                'visibility' => 'public',
                'dashboards' => [
                    [
                        'name' => 'Pertumbuhan Ekonomi & Inflasi',
                        'description' => 'Grafik pergerakan laju inflasi bulanan dan indikator produk domestik regional bruto.',
                        'visibility' => 'public',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000006',
                    ],
                ],
            ],
            [
                'name' => 'Transportasi',
                'description' => 'Data mobilitas, angkutan umum, kepadatan lalu lintas, dan infrastruktur transportasi kota.',
                'visibility' => 'public',
                'dashboards' => [
                    [
                        'name' => 'Mobilitas Angkutan Perkotaan',
                        'description' => 'Statistik penumpang Trans Jogja dan volume kendaraan pada simpul-simpul jalan utama.',
                        'visibility' => 'public',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000007',
                    ],
                ],
            ],
            [
                'name' => 'Kependudukan',
                'description' => 'Data demografi penduduk, piramida usia, dan mutasi kependudukan di Daerah Istimewa Yogyakarta.',
                'visibility' => 'public',
                'dashboards' => [
                    [
                        'name' => 'Demografi & Piramida Usia',
                        'description' => 'Distribusi jumlah penduduk berdasarkan kelompok usia, jenis kelamin, dan kelurahan.',
                        'visibility' => 'public',
                        'superset_id' => 'c0a80101-0000-0000-0000-000000000008',
                    ],
                ],
            ],
        ];

        foreach ($categories as $catData) {
            $dashboards = $catData['dashboards'] ?? [];
            unset($catData['dashboards']);

            $menu = Menu::firstOrCreate(
                ['name' => $catData['name']],
                $catData
            );

            foreach ($dashboards as $dData) {
                $dData['menu_id'] = $menu->id;
                MenuContent::firstOrCreate(
                    ['name' => $dData['name']],
                    $dData
                );
            }
        }
    }
}
