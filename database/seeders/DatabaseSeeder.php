<?php

namespace Database\Seeders;

use App\Models\Menu;
use App\Models\Page;
use App\Models\Setting;
use App\Models\User;
use App\Support\AdminAccount;
use App\Support\PermissionCatalog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        PermissionCatalog::seedDefaults();
        $this->createFirstAdmin();

        // cPanel runs this seeder on every deployment. Starter content belongs to a new installation only:
        // pages, menu items or settings an admin removed must not come back.
        if (Setting::query()->whereKey('site_name')->exists()) {
            return;
        }
        foreach ([
            'site_name' => 'Besofton Insights',
            'tagline' => 'Ide, Panduan, Insights.',
            'default_description' => 'Artikel, tutorial, dan strategi digital dari Besofton.',
        ] as $key => $value) {
            Setting::firstOrCreate(['key' => $key], ['value' => $value]);
        }
        foreach ([
            'about' => ['Tentang Besofton Insights', '<p>Besofton Insights adalah ruang berbagi pengetahuan teknologi, tutorial, dan pengalaman praktis dari tim Besofton.</p>'],
            'privacy-policy' => ['Kebijakan Privasi', '<p>Kami menggunakan data akun untuk menyediakan bookmark, riwayat baca, dan progres belajar. Data tidak dijual kepada pihak lain. Hubungi tim Besofton untuk permintaan terkait data pribadi Anda.</p>'],
            'editorial-policy' => ['Kebijakan Editorial', '<p>Konten dibuat oleh penulis Besofton dan ditinjau sebelum diterbitkan. Kami memperbarui artikel ketika ada perubahan fakta atau teknologi. Koreksi dapat diajukan melalui halaman kontak. Bantuan AI, bila digunakan, tetap diperiksa oleh manusia sebelum publikasi.</p>'],
        ] as $slug => [$title, $content]) {
            Page::firstOrCreate(['slug' => $slug], ['title' => $title, 'content' => $content, 'is_published' => true]);
        }
        foreach (['footer' => ['Tentang' => '/about', 'Privasi' => '/privacy-policy', 'Kebijakan editorial' => '/editorial-policy']] as $location => $links) {
            $menu = Menu::firstOrCreate(['location' => $location], ['name' => ucfirst($location).' Menu']);
            foreach ($links as $label => $url) {
                $menu->items()->firstOrCreate(['url' => $url], ['label' => $label, 'sort_order' => 0, 'is_active' => true]);
            }
        }
        $this->call(HeaderNavigationSeeder::class);
        $this->call(HomepageSettingsSeeder::class);
        $this->call(PublicThemeSettingsSeeder::class);
    }

    private function createFirstAdmin(): void
    {
        // Any existing account means this is not a new installation. An administrator who was deleted,
        // renamed or demoted must never come back through a deployment.
        if (User::query()->exists()) {
            return;
        }
        $email = config('install.admin_email');
        $password = AdminAccount::seedPassword();
        if (! $email || ! $password) {
            $this->command?->warn('Superadmin belum dibuat. Jalankan php artisan admin:create EMAIL, atau isi SEED_ADMIN_EMAIL dan SEED_ADMIN_PASSWORD sebelum seeding pertama.');

            return;
        }
        if ($problem = AdminAccount::passwordProblem($password)) {
            $this->command?->warn('Superadmin belum dibuat. SEED_ADMIN_PASSWORD ditolak: '.$problem);

            return;
        }
        AdminAccount::create($email, $password);
    }
}
