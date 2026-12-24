<?php

use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Post;
use App\Models\Setting;
use App\Models\User;
use App\Support\AdminAccount;
use App\Support\HomeSections;
use App\Support\PublicTemplate;
use App\Support\PublicTheme;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Symfony\Component\Yaml\Yaml;

/** Run a test against its own public directory, as on a host with another document root. */
function withPublicPath(Closure $callback): void
{
    $path = storage_path('framework/testing/public-'.bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($path.'/uploads');
    $original = public_path();
    app()->usePublicPath($path);
    try {
        $callback($path);
    } finally {
        app()->usePublicPath($original);
        File::deleteDirectory($path);
    }
}

function preflight(bool $strict = false): array
{
    $code = Artisan::call('deployment:check', ['--strict' => $strict]);

    return [$code, Artisan::output()];
}

test('seeding a new installation never creates an account with a known password', function () {
    seedAdministrator(null, null);
    $this->seed(DatabaseSeeder::class);
    expect(User::count())->toBe(0);
    foreach (['asddsa123', 'pendek'] as $password) {
        seedAdministrator('a@example.test', $password);
        $this->seed(DatabaseSeeder::class);
        expect(User::count())->toBe(0);
    }
    seedAdministrator('a@example.test', 'rahasia-uji-panjang');
    $this->seed(DatabaseSeeder::class);
    expect(User::sole())->role->toBe('superadmin')->email->toBe('a@example.test');
});

test('seeding on every deployment does not recreate an account or removed content', function () {
    seedAdministrator('awal@example.test', 'rahasia-uji-panjang');
    $this->seed(DatabaseSeeder::class);
    User::sole()->update(['email' => 'baru@example.test']);
    Page::where('slug', 'editorial-policy')->delete();
    Menu::where('location', 'footer')->first()->items()->where('url', '/privacy-policy')->delete();
    PublicTemplate::activate('corporate-modern', PublicTheme::defaults('corporate-modern'));
    Setting::putValue('site_name', 'KGN Institute');
    Setting::putValue('footer_copyright', 'KGN');
    $before = Setting::orderBy('key')->pluck('value', 'key')->all();

    $this->seed(DatabaseSeeder::class);
    expect(User::sole()->email)->toBe('baru@example.test')
        ->and(Page::where('slug', 'editorial-policy')->exists())->toBeFalse()
        ->and(Menu::where('location', 'footer')->first()->items()->where('url', '/privacy-policy')->exists())->toBeFalse()
        ->and(Setting::orderBy('key')->pluck('value', 'key')->all())->toBe($before)
        ->and(PublicTemplate::active())->toBe('corporate-modern');
});

test('demo content is refused in production', function () {
    app()->detectEnvironment(fn () => 'production');
    try {
        expect(fn () => (new DemoSeeder)->run())->toThrow(RuntimeException::class);
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
    expect(User::count())->toBe(0);
});

test('admin:create asks for a strong password and never overwrites an account', function () {
    $ask = 'Password (minimal 12 karakter)';
    $this->artisan('admin:create', ['email' => 'salah'])->assertFailed();
    $this->artisan('admin:create', ['email' => 'a@example.test'])->expectsQuestion($ask, 'pendek')->assertFailed();
    $this->artisan('admin:create', ['email' => 'a@example.test'])->expectsQuestion($ask, 'rahasia-uji-panjang')->expectsQuestion('Ulangi password', 'berbeda')->assertFailed();
    expect(User::count())->toBe(0);
    $this->artisan('admin:create', ['email' => 'A@example.test'])->expectsQuestion($ask, 'rahasia-uji-panjang')->expectsQuestion('Ulangi password', 'rahasia-uji-panjang')->assertSuccessful();
    $user = User::sole();
    expect($user->email)->toBe('a@example.test')->and(Hash::check('rahasia-uji-panjang', $user->password))->toBeTrue();
    $this->artisan('admin:create', ['email' => 'a@example.test'])->assertFailed();
    expect(User::sole()->password)->toBe($user->password);
});

test('uploads follow the configured public path and are readable by another user', function () {
    withPublicPath(function (string $public) {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $response = $this->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->image('foto.jpg', 800, 500), 'alt_text' => 'Foto'])->assertCreated();
        $media = Media::sole();
        expect(is_file($public.'/'.$media->path))->toBeTrue()->and($media->path)->toMatch('~^uploads/\d{4}/\d{2}/[A-Za-z0-9]{40}\.jpg$~')->and($response->json('url'))->toEndWith($media->path);
        foreach (File::allFiles($public.'/uploads') as $file) {
            expect(fileperms($file->getPathname()) & 0044)->toBe(0044, $file->getFilename());
        }
        $this->patch(route('admin.settings.update'), ['site_name' => 'Uji', 'logo' => UploadedFile::fake()->image('logo.png', 200, 100), 'favicon' => UploadedFile::fake()->image('favicon.png', 64, 64)])->assertSessionHasNoErrors();
        foreach (['logo_path', 'favicon_path'] as $key) {
            expect(is_file($public.'/'.Setting::valueFor($key)))->toBeTrue();
        }
    });
});

test('files that are not real images are rejected', function (string $name, string $content) {
    withPublicPath(function (string $public) use ($name, $content) {
        $this->actingAs(User::factory()->create(['role' => 'superadmin']))->postJson(route('admin.media.store'), ['file' => UploadedFile::fake()->createWithContent($name, $content), 'alt_text' => 'x'])->assertUnprocessable();
        expect(Media::count())->toBe(0)->and(File::allFiles($public.'/uploads'))->toBe([]);
    });
})->with([
    'php' => ['shell.php', '<?php echo 1;'], 'php named as an image' => ['shell.jpg', '<?php echo 1;'], 'double extension' => ['shell.php.gif', "GIF89a\x01\x00\x01\x00\x00\x00\x00;<?php echo 1;"],
    'svg script' => ['x.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'], 'html' => ['x.html', '<script>alert(1)</script>'], 'htaccess' => ['.htaccess', 'AddType application/x-httpd-php .jpg'],
]);

test('media deletion needs permission and never leaves the upload folder', function () {
    withPublicPath(function (string $public) {
        File::put($public.'/index.php', 'inti');
        File::put($public.'/uploads/foto.jpg', 'gambar');
        $media = Media::create(['path' => 'uploads/foto.jpg', 'mime_type' => 'image/jpeg', 'size' => 1, 'alt_text' => 'x']);
        $outside = Media::create(['path' => 'uploads/../index.php', 'mime_type' => 'image/jpeg', 'size' => 1, 'alt_text' => 'x']);
        foreach (['author', 'reader'] as $role) {
            $this->actingAs(User::factory()->create(['role' => $role]))->deleteJson(route('admin.media.destroy', $media))->assertForbidden();
        }
        $this->actingAs(User::factory()->create(['role' => 'superadmin']));
        $this->delete(route('admin.media.destroy', $outside))->assertRedirect();
        expect(is_file($public.'/index.php'))->toBeTrue()->and(is_file($public.'/uploads/foto.jpg'))->toBeTrue();
        $this->delete(route('admin.media.destroy', $media))->assertSessionHas('success');
        expect(is_file($public.'/uploads/foto.jpg'))->toBeFalse();
    });
});

test('media used by any template, setting, page or article cannot be deleted', function (string $place) {
    withPublicPath(function (string $public) use ($place) {
        File::put($public.'/uploads/dipakai.jpg', 'gambar');
        $media = Media::create(['path' => 'uploads/dipakai.jpg', 'mime_type' => 'image/jpeg', 'size' => 1, 'alt_text' => 'x']);
        $url = 'https://example.test/uploads/dipakai.jpg';
        match ($place) {
            'hero' => Setting::putValue('home_hero_image', $url),
            'inactive template content' => HomeSections::save('corporate-modern', ['layout' => [], 'content' => ['about' => ['heading' => 'x', 'image' => $url]]]),
            'sharing image' => Setting::putValue('default_og_image', $url),
            'page' => Page::create(['title' => 'x', 'slug' => 'x', 'content' => '<img src="'.$url.'">', 'is_published' => true]),
            'article sharing image' => Post::create(['title' => 'x', 'slug' => 'x', 'status' => 'draft', 'content' => 'x', 'og_image' => $url]),
        };
        $this->actingAs(User::factory()->create(['role' => 'superadmin']))->delete(route('admin.media.destroy', $media))->assertSessionHas('error');
        expect(is_file($public.'/uploads/dipakai.jpg'))->toBeTrue()->and(Media::count())->toBe(1);
    });
})->with(['hero', 'inactive template content', 'sharing image', 'page', 'article sharing image']);

test('preflight passes on a sound production configuration and prints no secrets', function () {
    config(['app.env' => 'production', 'app.debug' => false, 'app.url' => 'https://contoh-klien.id']);
    app()->detectEnvironment(fn () => 'production');
    try {
        AdminAccount::create('a@example.test', 'rahasia-uji-panjang');
        [$code, $output] = preflight(true);
        expect($code)->toBe(0)->and($output)->toContain('0 blocker', 'NOT VERIFIED')->not->toContain((string) config('app.key'), 'rahasia-uji-panjang', 'a@example.test');
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});

test('preflight reports blockers without changing anything', function () {
    app()->detectEnvironment(fn () => 'production');
    try {
        config(['app.debug' => true, 'app.url' => 'http://localhost', 'app.key' => 'rusak']);
        User::factory()->create(['role' => 'superadmin', 'password' => Hash::make('asddsa123')]);
        DB::table('migrations')->where('migration', 'like', '%visitor_analytics')->delete();
        [$code, $output] = preflight(true);
        expect($code)->toBe(1)->and($output)->toContain('1 migration belum dijalankan', 'password bawaan yang diketahui publik', 'matikan di production', 'Kosong atau tidak valid')->not->toContain('rusak', 'asddsa123');
        expect(preflight()[0])->toBe(0);
        expect(DB::table('migrations')->where('migration', 'like', '%visitor_analytics')->exists())->toBeFalse();
        withPublicPath(fn () => expect(preflight(true)[1])->toContain('manifest.json tidak ada'));
    } finally {
        app()->detectEnvironment(fn () => 'testing');
    }
});

test('preflight hides database details when the connection fails', function () {
    config(['database.connections.rusak' => ['driver' => 'mysql', 'host' => '127.0.0.1', 'port' => 1, 'database' => 'rahasia_db', 'username' => 'rahasia_user', 'password' => 'rahasia_pw'], 'database.default' => 'rusak']);
    try {
        [$code, $output] = preflight(true);
    } finally {
        config(['database.default' => 'sqlite']);
    }
    expect($code)->toBe(1)->and($output)->toContain('Koneksi database')->not->toContain('rahasia_db', 'rahasia_user', 'rahasia_pw');
});

test('cache, session and queue run on file, database and sync drivers without Redis', function (string $cache, string $session, string $queue) {
    config(['cache.default' => $cache, 'session.driver' => $session, 'queue.default' => $queue]);
    $this->get('/')->assertOk();
    dispatch(fn () => cache()->put('deployment-test', 'jalan', 60));
    if ($queue === 'database') {
        expect(DB::table('jobs')->count())->toBe(1);
        Artisan::call('queue:work', ['--stop-when-empty' => true, '--max-time' => 5, '--tries' => 1]);
    }
    expect(DB::table('jobs')->count())->toBe(0)->and(cache()->pull('deployment-test'))->toBe('jalan');
})->with([['file', 'file', 'sync'], ['database', 'database', 'database'], ['file', 'database', 'database']]);

test('the Docker stack shares uploads and keeps client files out of the image', function () {
    $compose = Yaml::parseFile(base_path('docker-compose.yml'));
    $uploads = 'blog_uploads:/var/www/html/public/uploads';
    foreach (['app', 'queue', 'scheduler'] as $service) {
        expect($compose['services'][$service]['volumes'])->toContain($uploads, 'blog_storage:/var/www/html/storage');
    }
    $web = collect($compose['services']['web']['volumes'])->first(fn ($volume) => is_array($volume));
    expect($web)->toMatchArray(['source' => 'blog_uploads', 'target' => '/var/www/html/public/uploads', 'read_only' => true])
        ->and($compose['volumes'])->toHaveKeys(['blog_storage', 'blog_uploads', 'blog_database'])->and($compose['name'])->toBe('kgninstitute-blog');
    expect(File::get(base_path('.dockerignore')))->toContain("\npublic/uploads/*\n", "\nstorage/app/*\n", "\n.env\n");
    expect(File::get(base_path('Dockerfile')))->toContain('chown -R www-data:www-data storage bootstrap/cache public/uploads')->not->toContain('777');
});

test('an administrator who was removed, demoted or given a new password stays that way after redeployment', function () {
    seedAdministrator('awal@example.test', 'rahasia-uji-panjang');
    $this->seed(DatabaseSeeder::class);
    $first = User::sole();
    $first->forceFill(['password' => Hash::make('password-baru-pemilik')])->save();
    $this->seed(DatabaseSeeder::class);
    expect(Hash::check('password-baru-pemilik', $first->refresh()->password))->toBeTrue();

    $editor = User::factory()->create(['role' => 'editor']);
    $first->delete();
    $this->seed(DatabaseSeeder::class);
    expect(User::sole()->is($editor))->toBeTrue()->and($editor->refresh()->role)->toBe('editor');
});

test('the seed password never reaches the configuration cache and a leftover is reported', function () {
    seedAdministrator('a@example.test', 'rahasia-uji-panjang');
    expect(json_encode(config()->all()))->not->toContain('rahasia-uji-panjang');
    $this->seed(DatabaseSeeder::class);
    [, $output] = preflight();
    expect($output)->toContain('SEED_ADMIN_PASSWORD')->not->toContain('rahasia-uji-panjang');

    // With a cached configuration .env is not loaded, so the file itself is inspected.
    seedAdministrator(null, null);
    $directory = storage_path('framework/testing/env-'.bin2hex(random_bytes(4)));
    File::ensureDirectoryExists($directory);
    app()->useEnvironmentPath($directory);
    try {
        foreach (['SEED_ADMIN_PASSWORD=' => false, 'SEED_ADMIN_PASSWORD=""' => false, '# SEED_ADMIN_PASSWORD=x' => false, 'SEED_ADMIN_PASSWORD=isi' => true, 'SEED_DEFAULT_PASSWORD="isi"' => true] as $line => $remains) {
            File::put($directory.'/.env', "APP_ENV=production\n$line\n");
            expect(AdminAccount::seedPasswordRemains())->toBe($remains, $line);
        }
    } finally {
        app()->useEnvironmentPath(base_path());
        File::deleteDirectory($directory);
    }
});

test('accounts of every CMS role with a published password are counted', function () {
    foreach (['editor', 'author', 'reader'] as $role) {
        User::factory()->create(['role' => $role, 'password' => Hash::make('asddsa123')]);
    }
    expect(AdminAccount::withPublicPassword())->toBe(2);
});

/** Address, host and scheme the application sees. */
function seenAddress(array $server, string $host = 'situs.test'): string
{
    Route::get('/_alamat', fn () => request()->ip().' '.request()->getHost().' '.request()->getScheme());

    return test()->withServerVariables($server)->get('http://'.$host.'/_alamat')->getContent();
}

test('forwarded headers are ignored without a configured proxy', function (string $host) {
    // What config/trustedproxy.php returns when TRUSTED_PROXIES is empty.
    config(['trustedproxy.proxies' => []]);
    expect(seenAddress(['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1', 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTP_X_FORWARDED_HOST' => 'jahat.test'], $host))->toBe("198.51.100.7 $host http");
})->with(['situs.test', 'palsu.on-forge.com', 'palsu.on-vapor.com']);

test('the empty proxy setting is never null', function () {
    $previous = $_SERVER['TRUSTED_PROXIES'] ?? null;
    $_SERVER['TRUSTED_PROXIES'] = '';
    expect((require config_path('trustedproxy.php'))['proxies'])->toBe([]);
    $_SERVER['TRUSTED_PROXIES'] = '172.18.0.1';
    expect((require config_path('trustedproxy.php'))['proxies'])->toBe('172.18.0.1');
    unset($_SERVER['TRUSTED_PROXIES']);
    if ($previous !== null) {
        $_SERVER['TRUSTED_PROXIES'] = $previous;
    }
});

test('behind the configured proxy the address appended by Nginx wins over a forged one', function (string $trusted) {
    config(['trustedproxy.proxies' => $trusted]);
    $gateway = ['REMOTE_ADDR' => '172.18.0.1', 'HTTP_X_FORWARDED_PROTO' => 'https'];
    // Nginx: proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
    expect(seenAddress($gateway + ['HTTP_X_FORWARDED_FOR' => '203.0.113.9']))->toBe('203.0.113.9 situs.test https')
        ->and(seenAddress($gateway + ['HTTP_X_FORWARDED_FOR' => '1.1.1.1, 203.0.113.9']))->toBe('203.0.113.9 situs.test https')
        ->and(seenAddress($gateway + ['HTTP_X_FORWARDED_FOR' => '203.0.113.9', 'HTTP_X_FORWARDED_HOST' => 'jahat.test']))->toBe('203.0.113.9 situs.test https')
        // Reached without the proxy: the caller's own address counts.
        ->and(seenAddress(['REMOTE_ADDR' => '198.51.100.7', 'HTTP_X_FORWARDED_FOR' => '1.1.1.1']))->toBe('198.51.100.7 situs.test http');
})->with(['172.18.0.1', '172.18.0.0/16', '10.0.0.5, 172.18.0.1']);

test('login attempts are limited per real visitor behind the proxy', function () {
    config(['trustedproxy.proxies' => '172.18.0.1']);
    $attempt = fn (string $forwarded) => $this->withServerVariables(['REMOTE_ADDR' => '172.18.0.1', 'HTTP_X_FORWARDED_FOR' => $forwarded])
        ->post('/admin/login', ['email' => 'x@example.test', 'password' => 'salah'])->getStatusCode();
    foreach (range(1, 5) as $number) {
        expect($attempt("10.9.9.$number, 203.0.113.9"))->toBe(302);
    }
    expect($attempt('10.9.9.99, 203.0.113.9'))->toBe(429)->and($attempt('203.0.113.10'))->toBe(302);
});

test('upload protection does not depend on a file inside the upload folder', function () {
    $rules = File::get(public_path('.htaccess'));
    expect($rules)->toContain('RewriteRule ^(?:uploads|storage)/')->and(File::get(base_path('docker/nginx/default.conf')))->toContain('location ^~ /uploads/')
        ->and(is_file(public_path('uploads/.htaccess')))->toBeTrue();
    preg_match('~RewriteRule (\^\(\?:uploads\|storage\)/\S+) - \[F,NC,L\]~', $rules, $pattern);
    foreach (['uploads/x.php' => 1, 'uploads/2026/12/x.PHP7' => 1, 'uploads/x.php.jpg' => 1, 'uploads/x.phtml' => 1, 'storage/x.php/a' => 1, 'uploads/x.html' => 1, 'uploads/foto.jpg' => 0, 'uploads/dokumen.pdf' => 0, 'uploads/branding/logo-php.png' => 0, 'uploads/js-foto.webp' => 0] as $path => $blocked) {
        expect(preg_match('~'.$pattern[1].'~i', $path))->toBe($blocked, $path);
    }
});

test('the database root password is not handed to application containers', function () {
    $services = Yaml::parseFile(base_path('docker-compose.yml'))['services'];
    foreach (['app', 'queue', 'scheduler'] as $service) {
        expect($services[$service]['environment']['DB_ROOT_PASSWORD'])->toBe('');
    }
    expect($services['web']['ports'][0])->toStartWith('127.0.0.1:')->and($services['db']['ports'][0])->toStartWith('127.0.0.1:')->and($services['app'])->not->toHaveKey('ports');
});
