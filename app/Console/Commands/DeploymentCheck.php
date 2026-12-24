<?php

namespace App\Console\Commands;

use App\Support\AdminAccount;
use Illuminate\Console\Command;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

/** Read-only deployment preflight. Never prints credentials, repairs, migrates or writes anything. */
class DeploymentCheck extends Command
{
    private const PASS = 'PASS';

    private const WARN = 'WARN';

    private const FAIL = 'FAIL';

    private const UNKNOWN = 'NOT VERIFIED';

    private const MINIMUM_PHP = '8.3.0';

    private const EXTENSIONS = ['ctype', 'curl', 'dom', 'fileinfo', 'filter', 'hash', 'iconv', 'json', 'libxml', 'mbstring', 'openssl', 'pcre', 'pdo', 'session', 'simplexml', 'tokenizer', 'xml', 'xmlwriter'];

    protected $signature = 'deployment:check {--strict : Return a failure code when a blocker (FAIL) is found}';

    protected $description = 'Check (read-only) whether this server is ready to run the application';

    /** @var array<int, array{string, string, string}> */
    private array $rows = [];

    public function handle(): int
    {
        $this->php();
        $this->application();
        $this->proxies();
        if ($this->database()) {
            $this->migrations();
            $this->administrators();
        } else {
            $this->add(self::UNKNOWN, 'Migration, engine, akun admin', 'Butuh koneksi database.');
        }
        $this->files();
        $this->drivers();
        $this->scheduler();
        $this->add(self::UNKNOWN, 'Document root', 'Buka APP_URL/.env dan APP_URL/composer.json di browser; keduanya harus 403 atau 404.');

        $this->table(['Status', 'Pemeriksaan', 'Keterangan'], $this->rows);
        $failures = count(array_filter($this->rows, fn ($row) => $row[0] === self::FAIL));
        $warnings = count(array_filter($this->rows, fn ($row) => $row[0] === self::WARN));
        $this->line("$failures blocker, $warnings peringatan. Tidak ada yang diubah.");

        return $failures > 0 && $this->option('strict') ? self::FAILURE : self::SUCCESS;
    }

    private function add(string $status, string $check, string $detail): void
    {
        $this->rows[] = [$status, $check, $detail];
    }

    private function php(): void
    {
        $this->add(version_compare(PHP_VERSION, self::MINIMUM_PHP, '>=') ? self::PASS : self::FAIL, 'Versi PHP', PHP_VERSION.' (minimum 8.3, disarankan 8.4)');
        $required = self::EXTENSIONS;
        if (in_array(config('database.connections.'.config('database.default').'.driver'), ['mysql', 'mariadb'], true)) {
            $required[] = 'pdo_mysql';
        }
        $missing = array_values(array_filter($required, fn ($extension) => ! extension_loaded($extension)));
        $this->add($missing ? self::FAIL : self::PASS, 'Ekstensi PHP wajib', $missing ? 'Belum aktif: '.implode(', ', $missing) : count($required).' ekstensi aktif');
        $webp = function_exists('imagewebp');
        $this->add($webp ? self::PASS : self::WARN, 'GD dengan WebP', $webp ? 'Aktif' : 'Tidak aktif; upload tetap jalan tanpa versi gambar kecil');
        $upload = min($this->bytes(ini_get('upload_max_filesize')), $this->bytes(ini_get('post_max_size')));
        $memory = $this->bytes(ini_get('memory_limit'));
        $this->add($upload < 6 * 1024 ** 2 || $memory < 128 * 1024 ** 2 ? self::WARN : self::PASS, 'Batas PHP (CLI)',
            'upload_max_filesize '.ini_get('upload_max_filesize').', post_max_size '.ini_get('post_max_size').', memory_limit '.ini_get('memory_limit').'. PHP web bisa berbeda.');
    }

    private function bytes(string|false $value): int
    {
        $number = (int) $value;
        if ($number <= 0) {
            return PHP_INT_MAX; // 0 and -1 mean unlimited.
        }

        return $number * match (strtolower(substr((string) $value, -1))) {
            'g' => 1024 ** 3, 'm' => 1024 ** 2, 'k' => 1024, default => 1,
        };
    }

    private function application(): void
    {
        $production = app()->environment('production');
        $this->add($production ? self::PASS : self::WARN, 'APP_ENV', (string) config('app.env'));

        $key = (string) config('app.key');
        $decoded = str_starts_with($key, 'base64:') ? (string) base64_decode(substr($key, 7), true) : $key;
        $valid = $key !== '' && Encrypter::supported($decoded, (string) config('app.cipher'));
        $this->add($valid ? self::PASS : self::FAIL, 'APP_KEY', $valid ? 'Tersedia dan valid' : 'Kosong atau tidak valid');

        $debug = (bool) config('app.debug');
        $this->add($debug ? ($production ? self::FAIL : self::WARN) : self::PASS, 'APP_DEBUG', $debug ? 'Aktif; matikan di production' : 'Nonaktif');

        $url = (string) config('app.url');
        $host = (string) parse_url($url, PHP_URL_HOST);
        $problem = match (true) {
            filter_var($url, FILTER_VALIDATE_URL) === false || $host === '' => 'bukan URL yang valid',
            (string) parse_url($url, PHP_URL_PATH) !== '' => 'jangan diakhiri path atau garis miring',
            $production && in_array($host, ['localhost', '127.0.0.1', 'example.com'], true) => 'masih alamat lokal atau contoh',
            $production && parse_url($url, PHP_URL_SCHEME) !== 'https' => 'production harus memakai https',
            default => null,
        };
        $this->add($problem ? ($production ? self::FAIL : self::WARN) : self::PASS, 'APP_URL', ($host ?: '(kosong)').($problem ? ': '.$problem : ''));
    }

    private function proxies(): void
    {
        $proxies = config('trustedproxy.proxies');
        $wildcard = in_array($proxies, ['*', '**'], true);
        $this->add($wildcard ? self::WARN : self::UNKNOWN, 'TRUSTED_PROXIES', match (true) {
            $wildcard => 'Memakai "*": aman hanya bila aplikasi tidak bisa dihubungi selain lewat proxy. Ganti dengan alamat proxy.',
            empty($proxies) => 'Kosong. Benar bila tidak ada proxy; di Docker isi alamat gateway (docs/deployment/docker-vps.md).',
            default => 'Terisi. Uji dengan header palsu sesuai docs/deployment/docker-vps.md.',
        });
    }

    private function database(): bool
    {
        $driver = (string) config('database.connections.'.config('database.default').'.driver');
        try {
            DB::connection()->getPdo();
        } catch (Throwable $exception) {
            // The driver message can contain the host and user name.
            $this->add(self::FAIL, 'Koneksi database', $driver.': gagal (kode '.$exception->getCode().'). Periksa DB_* di .env.');

            return false;
        }
        $this->add(self::PASS, 'Koneksi database', $driver);
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->add(self::WARN, 'Engine database', 'Production sebaiknya memakai MySQL atau MariaDB.');

            return true;
        }
        $unsafe = (int) DB::selectOne("SELECT COUNT(*) AS total FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'BASE TABLE' AND ENGINE <> 'InnoDB'")->total;
        $this->add($unsafe ? self::FAIL : self::PASS, 'Engine database', $unsafe ? $unsafe.' tabel bukan InnoDB. Rincian: php artisan database:check-engine' : 'Semua tabel InnoDB');

        return true;
    }

    private function migrations(): void
    {
        $migrator = app('migrator');
        if (! $migrator->repositoryExists()) {
            $this->add(self::FAIL, 'Migration', 'Belum pernah dijalankan.');

            return;
        }
        $files = array_keys($migrator->getMigrationFiles([database_path('migrations'), ...$migrator->paths()]));
        $pending = count(array_diff($files, $migrator->getRepository()->getRan()));
        $this->add($pending ? self::FAIL : self::PASS, 'Migration', $pending ? $pending.' migration belum dijalankan' : count($files).' migration sudah dijalankan');
    }

    private function administrators(): void
    {
        if (! Schema::hasTable('users') || ! Schema::hasColumn('users', 'role')) {
            return;
        }
        $total = DB::table('users')->where('role', 'superadmin')->count();
        $exposed = AdminAccount::withPublicPassword();
        $serious = app()->environment('production') ? self::FAIL : self::WARN;
        $this->add($total === 0 || $exposed ? $serious : self::PASS, 'Akun Superadmin', match (true) {
            $total === 0 => 'Belum ada. Jalankan php artisan admin:create EMAIL',
            $exposed > 0 => $exposed.' akun CMS memakai password bawaan yang diketahui publik. Ganti sekarang.',
            default => $total.' akun, tidak ada yang memakai password bawaan',
        });
        if ($total > 0 && AdminAccount::seedPasswordRemains()) {
            $this->add(self::WARN, 'SEED_ADMIN_PASSWORD', 'Masih tersimpan di .env atau environment. Hapus; akun sudah dibuat.');
        }
    }

    private function files(): void
    {
        $root = function_exists('posix_geteuid') && posix_geteuid() === 0;
        foreach ([
            'storage' => [storage_path('app'), storage_path('app/public'), storage_path('framework/cache'), storage_path('framework/sessions'), storage_path('framework/views'), storage_path('logs')],
            'bootstrap/cache' => [base_path('bootstrap/cache')],
            'public/uploads' => [public_path('uploads')],
        ] as $label => $paths) {
            $bad = array_values(array_filter($paths, fn ($path) => ! is_dir($path) || ! is_writable($path)));
            // Root can write anywhere, so its answer says nothing about the web server user.
            $status = $bad ? self::FAIL : ($root ? self::UNKNOWN : self::PASS);
            $this->add($status, 'Dapat ditulis: '.$label, $bad ? 'Tidak ada atau tidak dapat ditulis: '.implode(', ', array_map(fn ($path) => basename($path), $bad)) : ($root ? 'Dijalankan sebagai root; ulangi sebagai user web (www-data)' : 'Ya'));
        }

        $manifest = public_path('build/manifest.json');
        $entries = is_file($manifest) ? json_decode((string) file_get_contents($manifest), true) : null;
        if (! is_array($entries) || $entries === []) {
            $this->add(self::FAIL, 'Aset Vite', 'public/build/manifest.json tidak ada atau rusak. Sertakan hasil npm run build.');
        } else {
            $assets = collect($entries)->flatMap(fn ($entry) => [$entry['file'] ?? null, ...($entry['css'] ?? [])])->filter()->unique();
            $missing = $assets->reject(fn ($file) => is_file(public_path('build/'.$file)));
            $this->add($missing->isEmpty() ? self::PASS : self::FAIL, 'Aset Vite', $missing->isEmpty() ? $assets->count().' aset tersedia' : $missing->count().' aset di manifest tidak ditemukan');
        }

        $stored = is_dir(storage_path('app/public')) ? array_diff(scandir(storage_path('app/public')), ['.', '..', '.gitignore']) : [];
        $linked = is_dir(public_path('storage'));
        $this->add($linked || $stored === [] ? self::PASS : self::WARN, 'Tautan public/storage', $linked ? 'Tersedia' : ($stored === [] ? 'Tidak diperlukan; upload memakai public/uploads' : 'Ada file di storage/app/public. Jalankan php artisan storage:link'));
    }

    private function drivers(): void
    {
        $tables = ['cache' => ['cache.default', 'cache'], 'session' => ['session.driver', 'sessions'], 'queue' => ['queue.default', 'jobs']];
        foreach ($tables as $label => [$key, $table]) {
            $driver = (string) config($key);
            $problem = null;
            if ($driver === 'database') {
                try {
                    $problem = Schema::hasTable($table) ? null : 'tabel '.$table.' tidak ada';
                } catch (Throwable) {
                    $problem = 'database tidak dapat diperiksa';
                }
            } elseif ($driver === 'redis' && ! extension_loaded('redis') && config('database.redis.client') === 'phpredis') {
                $problem = 'ekstensi redis tidak aktif';
            }
            $volatile = in_array($driver, ['array', 'null'], true);
            $this->add($problem ? self::FAIL : ($volatile ? self::WARN : self::PASS), 'Driver '.$label, $driver.($problem ? ': '.$problem : ($volatile ? ': data tidak disimpan' : '')));
            if ($label === 'queue' && $driver === 'database' && ! $problem) {
                $oldest = DB::table('jobs')->min('available_at');
                $stuck = $oldest && $oldest < now()->subMinutes(15)->timestamp;
                $this->add($stuck ? self::WARN : self::UNKNOWN, 'Queue worker', $stuck ? 'Ada job menunggu lebih dari 15 menit; worker atau cron queue mungkin tidak berjalan' : 'Tidak ada job tertahan; proses worker tidak dapat dilihat dari sini');
            }
        }
    }

    private function scheduler(): void
    {
        try {
            $overdue = DB::table('posts')->where('status', 'scheduled')->where('scheduled_at', '<', now()->subMinutes(5))->count();
            $pruned = DB::table('analytics_state')->where('id', 1)->value('last_pruned_at');
        } catch (Throwable) {
            $this->add(self::UNKNOWN, 'Scheduler', 'Data pemeriksaan belum tersedia.');

            return;
        }
        if ($overdue > 0) {
            $this->add(self::WARN, 'Scheduler', $overdue.' artikel terjadwal lewat waktu terbit. Cron schedule:run mungkin tidak berjalan.');
        } elseif ($pruned && Carbon::parse($pruned, 'UTC')->gt(now()->subHours(49))) {
            $this->add(self::PASS, 'Scheduler', 'Tugas harian terakhir berjalan dalam dua hari ini');
        } else {
            $this->add(self::UNKNOWN, 'Scheduler', 'Belum ada bukti berjalan. Pastikan cron schedule:run aktif setiap menit.');
        }
    }
}
