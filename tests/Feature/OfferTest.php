<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class OfferTest extends TestCase
{
    private function file(string $name, string $content): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'gp');
        file_put_contents($path, $content);
        $this->beforeApplicationDestroyed(fn () => @unlink($path));

        return new UploadedFile($path, $name, null, null, true);
    }

    private function docx(string $xml): string
    {
        $path = tempnam(sys_get_temp_dir(), 'gp');
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::OVERWRITE);
        $zip->addFromString('word/document.xml', $xml);
        $zip->close();
        $content = file_get_contents($path);
        unlink($path);

        return $content;
    }

    private function read(UploadedFile $file)
    {
        return $this->actingAs($this->manager)->postJson('/project/baca-penawaran', ['offer' => $file]);
    }

    public function test_reads_same_values_as_old_application(): void
    {
        $this->read($this->file('p.pdf', file_get_contents(base_path('tests/fixture-penawaran.pdf'))))->assertExactJson([
            'reg_no' => '', 'po_no' => '045/PNW/MVP/I/2026', 'letter_date' => '2026-01-10',
            'name' => 'Penawaran Jasa Pembuatan Website', 'client' => 'PT Maju Bersama', 'value' => 5_000_000,
        ]);

        $this->read($this->file('p.TXT', "MVP MUSIC SCHOOL\nNomor: 045/PNW/MVP/I/2026\nTanggal: 10 Januari 2026\nPerihal: Penawaran Jasa Website\nKepada Yth.\nPT Maju Bersama\ndi Tempat\nNilai Total: Rp 5.000.000\n"))->assertExactJson([
            'reg_no' => '', 'po_no' => '045/PNW/MVP/I/2026', 'letter_date' => '2026-01-10',
            'name' => 'Penawaran Jasa Website', 'client' => 'PT Maju Bersama', 'value' => 5_000_000,
        ]);

        $paragraphs = ['Nomor: 088/PNW/MVP/III/2026', 'Tanggal: 12 Juni 2026', 'Perihal: Penawaran Konser', 'Kepada Yth.', 'Yayasan Musik &amp; Seni', 'Total: Rp 12.000.000'];
        $xml = '<w:document><w:body>'.implode('', array_map(fn ($p) => "<w:p><w:r><w:t>$p</w:t></w:r></w:p>", $paragraphs)).'</w:body></w:document>';
        $this->read($this->file('p.docx', $this->docx($xml)))->assertJson([
            'po_no' => '088/PNW/MVP/III/2026', 'letter_date' => '2026-06-12', 'client' => 'Yayasan Musik & Seni', 'value' => 12_000_000,
        ]);

        $this->read($this->file('r.txt', "Nomor Registrasi: MVP-REG-2026-099\nNo. PO: 777/PO/MVP/2026\nTanggal: 2026-03-01\nPerihal: Penawaran X\n"))->assertJson([
            'reg_no' => 'MVP-REG-2026-099', 'po_no' => '777/PO/MVP/2026', 'letter_date' => '2026-03-01', 'value' => null,
        ]);
    }

    public function test_reads_other_ways_of_writing(): void
    {
        foreach (['Rp. 1.500.000,-' => 1_500_000, 'Rp 1.500.000,50' => 1_500_001, 'Rp 1,500,000' => 1_500_000, 'Rp 750000' => 750_000, 'Rp 99.999.999.999.999' => null] as $text => $value) {
            $this->read($this->file('a.txt', "Total $text"))->assertJsonPath('value', $value);
        }
        foreach (['17 Agustus 2026' => '2026-08-17', '5 Oct 2026' => '2026-10-05', '31/12/2026' => '2026-12-31', '31 Februari 2026' => '', 'besok' => ''] as $text => $date) {
            $this->read($this->file('a.txt', "Tanggal: $text"))->assertJsonPath('letter_date', $date);
        }
        $this->read($this->file('a.txt', "Perihal: Caf\xE9"))->assertOk()->assertJsonPath('name', 'Café');
    }

    public function test_unreadable_files_give_a_clear_message(): void
    {
        $this->read($this->file('rusak.pdf', '%PDF-1.4 rusak'))->assertStatus(422)->assertJsonPath('message', 'PDF ini tidak bisa dibaca. Mungkin rusak atau dikunci dengan password.');
        $this->read($this->file('rusak.docx', 'bukan zip'))->assertStatus(422);
        $this->read($this->file('besar.docx', $this->docx(str_repeat(' ', 21 * 1024 * 1024))))->assertStatus(422)->assertJsonPath('message', 'Isi dokumen DOCX tidak bisa dibaca.');
        $this->read($this->file('surat.exe', 'x'))->assertStatus(422)->assertJsonPath('message', 'Berkas penawaran harus PDF, DOCX, TXT, MD, atau CSV.');
        $this->read($this->file('kosong.txt', "\n\n"))->assertOk()->assertJsonPath('po_no', '');
    }

    public function test_file_is_kept_with_project_and_only_manager_opens_it(): void
    {
        Storage::fake('local');
        $data = ['name' => 'Festival', 'po_no' => 'PO-1', 'pic_user_id' => $this->joko->id];
        $this->actingAs($this->manager);
        $this->post('/project', $data + ['offer' => $this->file('Penawaran (1) é.txt', 'Total Rp 9.000.000')])->assertSessionHasNoErrors();
        $project = Project::latest('id')->first();
        $url = "/project/{$project->id}";
        $this->get($url)->assertSee('Penawaran (1) é.txt');
        $this->assertStringContainsString('attachment', $this->get("$url/penawaran")->assertOk()->headers->get('content-disposition'));

        $this->put($url, $data)->assertSessionHasNoErrors();
        $this->assertSame($project->offer_path, $project->fresh()->offer_path);
        $this->put($url, ['po_no' => ''] + $data + ['offer' => $this->file('b.txt', 'b')])->assertSessionHasErrors('po_no');
        $this->put($url, $data + ['offer' => $this->file('b.exe', 'b')])->assertSessionHasErrors('offer');
        $this->assertCount(1, Storage::disk('local')->allFiles());
        $this->put($url, $data + ['offer' => $this->file('baru.pdf', '%PDF-1.4')])->assertSessionHasNoErrors();
        $this->assertSame([$project->fresh()->offer_path], Storage::disk('local')->allFiles());
        $this->assertStringContainsString('inline', $this->get("$url/penawaran")->headers->get('content-disposition'));

        $this->actingAs($this->joko)->get("$url/penawaran")->assertForbidden();
        $this->get($url)->assertOk()->assertDontSee('baru.pdf');
        $this->postJson('/project/baca-penawaran', [])->assertForbidden();

        $this->actingAs($this->manager)->delete($url)->assertSessionHas('success');
        $this->assertSame([], Storage::disk('local')->allFiles());
        $this->get("/project/{$this->project->id}/penawaran")->assertNotFound();
    }
}
