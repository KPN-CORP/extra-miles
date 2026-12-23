<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh untuk carousel banner di beranda aplikasi karyawan.
 *
 * Gambarnya digambar sendiri dengan GD (1920x1080, 16:9) ke
 * storage/app/public/assets/images/banners, jadi tidak perlu artwork asli
 * untuk menguji. Teks sengaja diletakkan di bagian atas: sudut kiri-bawah
 * banner tertutup pita sapaan di HomeHero.
 *
 * Idempoten: baris dikunci dengan judul lewat updateOrInsert, dan gambar yang
 * sudah ada tidak digambar ulang. Hanya menulis ke koneksi `mysql`.
 */
class BannerSampleDataSeeder extends Seeder
{
    private const FOLDER = 'assets/images/banners';

    private const WIDTH = 1920;

    private const HEIGHT = 1080;

    public function run(): void
    {
        $banners = [
            [
                'title' => 'Wellness Week - Morning Yoga & Gym Ceria',
                'file' => 'sample-banner-wellness.png',
                'headline' => 'WELLNESS WEEK',
                'tagline' => 'Morning Yoga & Gym Ceria - register now',
                'from' => [171, 47, 43],
                'to' => [120, 10, 10],
                'link_url' => '/wellness',
                'is_visible' => true,
            ],
            [
                'title' => 'Blood Donor Day',
                'file' => 'sample-banner-blood-donor.png',
                'headline' => 'BLOOD DONOR DAY',
                'tagline' => 'One bag, three lives - 3F Gama Tower',
                'from' => [214, 84, 38],
                'to' => [150, 30, 30],
                'link_url' => '/event',
                'is_visible' => true,
            ],
            [
                'title' => 'Your Voice Matters - Engagement Survey',
                'file' => 'sample-banner-survey.png',
                'headline' => 'YOUR VOICE MATTERS',
                'tagline' => 'Fill in the engagement survey this month',
                'from' => [32, 52, 96],
                'to' => [14, 24, 52],
                'link_url' => '/survey',
                'is_visible' => true,
            ],
            [
                'title' => 'KPN Corporation Website',
                'file' => 'sample-banner-external.png',
                'headline' => 'KPN CORPORATION',
                'tagline' => 'Opens kpn-corp.com in a new tab',
                'from' => [40, 40, 40],
                'to' => [10, 10, 10],
                'link_url' => 'https://www.kpn-corp.com',
                'is_visible' => true,
            ],
            [
                // Disembunyikan: membuktikan banner hidden tidak ikut terkirim ke app.
                'title' => 'Hidden Sample Banner',
                'file' => 'sample-banner-hidden.png',
                'headline' => 'HIDDEN BANNER',
                'tagline' => 'You should not see this in the app',
                'from' => [90, 90, 90],
                'to' => [50, 50, 50],
                'link_url' => null,
                'is_visible' => false,
            ],
        ];

        $font = $this->findFont();

        if (! $font) {
            $this->command?->warn('No TTF font found; sample banners are drawn with the built-in GD font.');
        }

        foreach ($banners as $order => $banner) {
            $path = self::FOLDER.'/'.$banner['file'];

            if (! Storage::disk('public')->exists($path)) {
                Storage::disk('public')->put($path, $this->drawBanner($banner, $font));
            }

            DB::table('banners')->updateOrInsert(
                ['title' => $banner['title']],
                [
                    'image' => $path,
                    'link_url' => $banner['link_url'],
                    'sort_order' => $order + 1,
                    'is_visible' => $banner['is_visible'],
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        $this->command?->info('Seeded '.count($banners).' sample banners.');
    }

    private function drawBanner(array $banner, ?string $font): string
    {
        $image = imagecreatetruecolor(self::WIDTH, self::HEIGHT);
        imageantialias($image, true);

        // Gradien diagonal sederhana: digambar per kolom.
        [$r1, $g1, $b1] = $banner['from'];
        [$r2, $g2, $b2] = $banner['to'];

        for ($x = 0; $x < self::WIDTH; $x++) {
            $t = $x / (self::WIDTH - 1);
            $color = imagecolorallocate(
                $image,
                (int) ($r1 + ($r2 - $r1) * $t),
                (int) ($g1 + ($g2 - $g1) * $t),
                (int) ($b1 + ($b2 - $b1) * $t),
            );
            imageline($image, $x, 0, $x, self::HEIGHT, $color);
        }

        // Lingkaran konsentris di kanan, gema dari banner kampanye asli.
        $ring = imagecolorallocatealpha($image, 255, 255, 255, 95);
        imagesetthickness($image, 6);
        foreach ([180, 260, 340, 420, 500] as $radius) {
            imagearc($image, 1560, 540, $radius * 2, $radius * 2, 0, 360, $ring);
        }

        $white = imagecolorallocate($image, 255, 255, 255);
        $soft = imagecolorallocatealpha($image, 255, 255, 255, 30);

        if ($font) {
            imagettftext($image, 96, 0, 120, 300, $white, $font, $banner['headline']);
            imagettftext($image, 44, 0, 124, 400, $soft, $font, $banner['tagline']);
        } else {
            imagestring($image, 5, 120, 240, $banner['headline'], $white);
            imagestring($image, 5, 120, 280, $banner['tagline'], $white);
        }

        ob_start();
        imagepng($image);
        imagedestroy($image);

        return ob_get_clean();
    }

    private function findFont(): ?string
    {
        $candidates = [
            'C:/Windows/Fonts/arialbd.ttf',
            'C:/Windows/Fonts/segoeuib.ttf',
            '/usr/share/fonts/truetype/dejavu/DejaVuSans-Bold.ttf',
            '/usr/share/fonts/dejavu/DejaVuSans-Bold.ttf',
            '/System/Library/Fonts/Supplemental/Arial Bold.ttf',
        ];

        foreach ($candidates as $candidate) {
            if (is_file($candidate)) {
                return $candidate;
            }
        }

        return null;
    }
}
