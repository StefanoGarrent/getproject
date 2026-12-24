<?php

namespace Tests\Feature;

use App\Models\Expense;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Tests\TestCase;
use ZipArchive;

class BackupTest extends TestCase
{
    public function test_backup_can_be_restored_and_old_ones_are_removed(): void
    {
        $storage = sys_get_temp_dir().'/gp-'.uniqid();
        File::ensureDirectoryExists($storage.'/app/private/bukti');
        File::put($storage.'/app/private/bukti/nota.jpg', 'gambar');
        $this->app->useStoragePath($storage);

        try {
            $text = "Nota 'miring' \\ baris\nkedua é";
            Expense::factory()->create(['project_id' => $this->project->id, 'description' => $text]);

            foreach ([1, 2, 3] as $i) {
                $this->travel(1)->seconds();
                $this->artisan('app:backup', ['--keep' => 2])->assertSuccessful();
            }
            $files = File::glob($storage.'/backups/*');
            $this->assertCount(2, $files);

            $zip = new ZipArchive;
            $zip->open(end($files));
            $this->assertSame('gambar', $zip->getFromName('berkas/bukti/nota.jpg'));
            $sql = $zip->getFromName('database.sql');
            $zip->close();
            $this->assertStringContainsString('CREATE TABLE `projects`', $sql);

            preg_match('/^INSERT INTO `expenses`.*?\\);$/ms', $sql, $insert);
            DB::table('expenses')->delete();
            DB::unprepared($insert[0]);
            $this->assertSame($text, Expense::sole()->description);
        } finally {
            File::deleteDirectory($storage);
        }
    }
}
