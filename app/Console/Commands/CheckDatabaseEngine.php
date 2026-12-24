<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/** Read-only: reports storage engines that would break atomic settings and template activation. */
class CheckDatabaseEngine extends Command
{
    /** Table => why its engine matters. Template activation writes only to settings. */
    private const TABLES = [
        'settings' => 'pengaturan dan aktivasi template',
        'sessions' => 'preview template',
        'cache' => 'cache pengaturan',
    ];

    protected $signature = 'database:check-engine {--strict : Return a failure code when a problem is found}';

    protected $description = 'Check (read-only) that MySQL/MariaDB tables support transactions';

    public function handle(): int
    {
        if (! in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->info('Tidak berlaku untuk driver '.DB::getDriverName().'.');

            return self::SUCCESS;
        }
        $server = DB::selectOne('SELECT VERSION() AS version, @@default_storage_engine AS engine');
        $engines = collect(DB::select('SELECT TABLE_NAME AS name, ENGINE AS engine FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = ?', ['BASE TABLE']))->pluck('engine', 'name');
        $rows = [['(default server)', $server->engine, 'tabel baru dari migration']];
        foreach (self::TABLES as $table => $purpose) {
            $rows[] = [$table, $engines[DB::getTablePrefix().$table] ?? '(tidak ada)', $purpose];
        }
        $this->line('Server: '.$server->version);
        $this->table(['Tabel', 'Engine', 'Dipakai untuk'], $rows);

        $unsafe = $engines->reject(fn ($engine) => strcasecmp((string) $engine, 'InnoDB') === 0);
        $defaultIsSafe = strcasecmp($server->engine, 'InnoDB') === 0;
        if ($unsafe->isEmpty() && $defaultIsSafe) {
            $this->info('Semua '.$engines->count().' tabel memakai InnoDB.');

            return self::SUCCESS;
        }
        if ($unsafe->isNotEmpty()) {
            $this->warn('PERINGATAN: '.$unsafe->count().' dari '.$engines->count().' tabel tidak memakai InnoDB: '.$unsafe->keys()->take(8)->implode(', ').($unsafe->count() > 8 ? ', ...' : '').'.');
            $this->warn('Tanpa InnoDB, penyimpanan yang gagal di tengah tidak dibatalkan. Aktivasi template dan pengaturan bisa tersimpan sebagian.');
        }
        if (! $defaultIsSafe) {
            $this->warn('PERINGATAN: default engine server adalah '.$server->engine.', sehingga tabel baru tidak mendukung transaksi.');
        }
        $this->line('Tidak ada yang diubah. Lihat docs/public-template-manager.md bagian Engine database.');

        return $this->option('strict') ? self::FAILURE : self::SUCCESS;
    }
}
