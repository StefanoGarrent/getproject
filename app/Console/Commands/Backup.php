<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use ZipArchive;

/** Simpan isi database dan semua berkas unggahan ke satu file zip. */
class Backup extends Command
{
    protected $signature = 'app:backup {--keep=14 : Jumlah backup terbaru yang disimpan}';

    protected $description = 'Backup database dan berkas unggahan ke storage/backups';

    /** Isinya sementara, tidak perlu dipulihkan. */
    private const WITHOUT_ROWS = ['sessions', 'cache', 'cache_locks', 'jobs', 'job_batches', 'failed_jobs'];

    public function handle(): int
    {
        $folder = storage_path('backups');
        File::ensureDirectoryExists($folder, 0700);
        $target = $folder.'/getproject-'.now()->format('Y-m-d-His').'.zip';
        $sql = tempnam($folder, 'sql');

        try {
            $this->dump($sql);

            $zip = new ZipArchive;
            if ($zip->open($target, ZipArchive::CREATE | ZipArchive::EXCL) !== true) {
                $this->error('Backup gagal: file zip tidak bisa dibuat.');

                return self::FAILURE;
            }
            $zip->addFile($sql, 'database.sql');
            $files = storage_path('app/private');
            foreach (File::isDirectory($files) ? File::allFiles($files) : [] as $file) {
                $zip->addFile($file->getPathname(), 'berkas/'.str_replace('\\', '/', $file->getRelativePathname()));
            }
            if (! $zip->close()) {
                $this->error('Backup gagal: file zip tidak bisa disimpan.');

                return self::FAILURE;
            }
        } finally {
            File::delete($sql);
        }

        $old = collect(File::glob($folder.'/getproject-*.zip'))->sortDesc()->slice(max(1, (int) $this->option('keep')));
        File::delete($old->all());

        $this->info('Backup tersimpan: '.basename($target).' ('.number_format(filesize($target) / 1024, 0, ',', '.').' KB)');

        return self::SUCCESS;
    }

    private function dump(string $path): void
    {
        $out = fopen($path, 'w');
        $pdo = DB::connection()->getPdo();
        fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n");

        // Satu transaksi supaya semua tabel berasal dari saat yang sama.
        DB::transaction(function () use ($out, $pdo) {
            foreach (Schema::getTableListing(Schema::getCurrentSchemaName(), false) as $table) {
                $create = ((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"))['Create Table'];
                fwrite($out, "\nDROP TABLE IF EXISTS `{$table}`;\n{$create};\n");

                if (in_array($table, self::WITHOUT_ROWS, true)) {
                    continue;
                }
                foreach (DB::table($table)->cursor() as $row) {
                    $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values((array) $row));
                    fwrite($out, "INSERT INTO `{$table}` VALUES (".implode(',', $values).");\n");
                }
            }
        });

        fwrite($out, "\nSET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
    }
}
