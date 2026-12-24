<?php

/**
 * Builds a release ZIP for hosting without Composer, Node or a terminal.
 *
 *   php scripts/build-release.php [git-ref]      (default: HEAD)
 *
 * Only committed files enter the package, so .env, uploads, logs and local databases cannot.
 * Run it with the PHP version of the target hosting.
 */
$root = dirname(__DIR__);
$ref = $argv[1] ?? 'HEAD';
$target = $root.'/release';
$work = $target.'/build-'.bin2hex(random_bytes(4));

function fail(string $message): never
{
    fwrite(STDERR, $message.PHP_EOL);
    exit(1);
}

function run(array $command, string $directory): void
{
    $process = proc_open($command, [STDIN, STDOUT, STDERR], $pipes, $directory);
    if (! is_resource($process) || proc_close($process) !== 0) {
        fail('Gagal menjalankan: '.implode(' ', $command));
    }
}

/** @return iterable<string, SplFileInfo> relative path => file */
function files(string $directory): iterable
{
    $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS));
    foreach ($iterator as $file) {
        yield str_replace('\\', '/', substr($file->getPathname(), strlen($directory) + 1)) => $file;
    }
}

function removeDirectory(string $directory): void
{
    foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($directory, FilesystemIterator::SKIP_DOTS), RecursiveIteratorIterator::CHILD_FIRST) as $file) {
        $file->isDir() && ! $file->isLink() ? rmdir($file->getPathname()) : unlink($file->getPathname());
    }
    rmdir($directory);
}

class_exists(ZipArchive::class) || fail('Ekstensi PHP zip diperlukan.');
exec('git -C '.escapeshellarg($root).' rev-parse --short '.escapeshellarg($ref), $output, $status);
$status === 0 || fail('Git ref tidak ditemukan: '.$ref);
exec('git -C '.escapeshellarg($root).' status --porcelain', $dirty);
if ($dirty !== []) {
    fwrite(STDERR, 'PERINGATAN: '.count($dirty).' perubahan belum di-commit dan TIDAK masuk paket.'.PHP_EOL);
}
$version = date('Ymd').'-'.$output[0];

mkdir($work, 0755, true);
register_shutdown_function(fn () => is_dir($work) && removeDirectory($work));

$archive = $target.'/source-'.$version.'.zip';
run(['git', 'archive', '--format=zip', '-o', $archive, $ref], $root);
$zip = new ZipArchive;
$zip->open($archive) === true && $zip->extractTo($work) || fail('Arsip source tidak dapat dibuka.');
$zip->close();
unlink($archive);

$composer = getenv('COMPOSER_BINARY') ?: trim((string) shell_exec(PHP_OS_FAMILY === 'Windows' ? 'where composer.phar 2>NUL' : 'command -v composer'));
$composer = strtok($composer, "\r\n") ?: fail('Composer tidak ditemukan. Atur COMPOSER_BINARY ke lokasi composer.phar.');
run([PHP_BINARY, $composer, 'install', '--no-dev', '--no-interaction', '--no-progress', '--prefer-dist', '--optimize-autoloader', '--no-scripts'], $work);
run([PHP_BINARY, $composer, 'check-platform-reqs', '--no-dev'], $work);

// Everything a server without Git, Composer or Node needs.
foreach (['.env.example', '.htaccess', 'artisan', 'public/index.php', 'public/.htaccess', 'public/uploads/.htaccess', 'public/build/manifest.json', 'vendor/autoload.php', 'bootstrap/cache/.gitignore', 'storage/framework/views/.gitignore', 'storage/framework/sessions/.gitignore', 'storage/logs/.gitignore', 'docs/deployment/cpanel-manual.md'] as $required) {
    is_file($work.'/'.$required) || fail('File wajib tidak ada di commit: '.$required);
}
foreach (json_decode((string) file_get_contents($work.'/public/build/manifest.json'), true) ?: fail('Manifest Vite rusak.') as $entry) {
    foreach ([$entry['file'], ...($entry['css'] ?? [])] as $asset) {
        is_file($work.'/public/build/'.$asset) || fail('Aset Vite belum di-commit: '.$asset.'. Jalankan npm run build lalu commit public/build.');
    }
}
is_dir($work.'/vendor/phpunit') && fail('Dependency development ikut terpasang.');

// Last line of defence: refuse to package anything private.
$forbidden = '~^(?:\.env$|\.env\.(?!example$)|auth\.json$|node_modules/|tests/|\.git/|storage/(?:logs|app|framework)/.*[^/]*(?<!\.gitignore)$|public/(?:hot$|uploads/(?!\.htaccess$)|storage/)|bootstrap/(?:cache/.*\.php$|public-path\.php$))|\.(?:sqlite|sql|sql\.gz|log)$~';
$package = $target.'/release-'.$version.'.zip';
$zip = new ZipArchive;
$zip->open($package, ZipArchive::CREATE | ZipArchive::OVERWRITE) === true || fail('ZIP tidak dapat dibuat.');
$count = 0;
foreach (files($work) as $path => $file) {
    if (preg_match('~(?:^|/)\.git/~', $path) === 1 || (! str_starts_with($path, 'vendor/') && preg_match($forbidden, $path) === 1)) {
        $zip->close();
        @unlink($package);
        fail('File tidak boleh masuk paket: '.$path);
    }
    // An application key, private key or cloud key in a source file.
    if (! str_starts_with($path, 'vendor/') && $file->getSize() < 1024 ** 2
        && preg_match('~base64:[A-Za-z0-9+/]{43}=|-----BEGIN [A-Z ]*PRIVATE KEY-----|\bAKIA[0-9A-Z]{16}\b~', (string) file_get_contents($file->getPathname())) === 1) {
        $zip->close();
        @unlink($package);
        fail('Kemungkinan credential di: '.$path);
    }
    $zip->addFile($file->getPathname(), $path);
    $count++;
}
$zip->close();
echo PHP_EOL."Paket siap: $package ($count file, ".round(filesize($package) / 1024 ** 2, 1).' MB, PHP '.PHP_VERSION.')'.PHP_EOL;
echo 'SHA-256: '.hash_file('sha256', $package).PHP_EOL;
