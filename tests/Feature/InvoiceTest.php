<?php

namespace Tests\Feature;

use App\Models\Setting;
use Tests\TestCase;

class InvoiceTest extends TestCase
{
    private function settings(array $changes = []): array
    {
        return $changes + ['company_name' => 'PT Uji & Rekan', 'tax_percent' => '11', 'bank_name' => 'Bank Uji', 'bank_account' => '123', 'payment_terms' => ''];
    }

    public function test_amount_in_words(): void
    {
        foreach ([
            0 => 'Nol rupiah', 11 => 'Sebelas rupiah', 15 => 'Lima belas rupiah', 100 => 'Seratus rupiah', 1000 => 'Seribu rupiah',
            1_250_000 => 'Satu juta dua ratus lima puluh ribu rupiah', 5_550_000 => 'Lima juta lima ratus lima puluh ribu rupiah',
            2_000_000_001 => 'Dua miliar satu rupiah', 1_109_999_999_999 => 'Satu triliun seratus sembilan miliar sembilan ratus sembilan puluh sembilan juta sembilan ratus sembilan puluh sembilan ribu sembilan ratus sembilan puluh sembilan rupiah',
        ] as $amount => $words) {
            $this->assertSame($words, terbilang($amount));
        }
    }

    public function test_invoice_uses_company_settings_and_tax(): void
    {
        $this->project->update(['value' => 5_000_000, 'letter_date' => '2025-12-30', 'client' => '<b>Klien</b>']);
        $url = "/project/{$this->project->id}/faktur";
        $this->actingAs($this->manager);
        $this->get($url)->assertOk()->assertSee('Nama perusahaan belum diisi')->assertDontSee('PPN');

        $this->get('/pengaturan')->assertOk();
        $this->put('/pengaturan', $this->settings())->assertSessionHasNoErrors();
        $this->get($url)->assertOk()
            ->assertSee(sprintf('INV/2025/%04d', $this->project->id))->assertSee('PT Uji & Rekan')->assertSee('PPN 11%')
            ->assertSee('Rp 550.000')->assertSee('Rp 5.550.000')->assertSee('Lima juta lima ratus lima puluh ribu rupiah')
            ->assertSee('23 Desember 2026')->assertSee('30 Desember 2025')->assertSee('<b>Klien</b>')->assertDontSee('<b>Klien</b>', false)
            ->assertSee('Pembayaran paling lambat 14 hari')->assertDontSee('belum diisi');
    }

    public function test_fractional_tax_is_rounded(): void
    {
        $this->project->update(['value' => 1_050]);
        $this->actingAs($this->manager)->put('/pengaturan', $this->settings(['tax_percent' => '1.10']));
        $this->get("/project/{$this->project->id}/faktur")->assertSee('PPN 1,1%')->assertSee('Rp 1.062');
    }

    public function test_bad_settings_are_rejected(): void
    {
        $this->actingAs($this->manager);
        $this->put('/pengaturan', $this->settings(['tax_percent' => '101', 'company_email' => 'x', 'company_name' => '']))->assertSessionHasErrors(['tax_percent', 'company_email', 'company_name']);
        $this->assertSame(0, Setting::count());
    }

    public function test_technician_has_no_access(): void
    {
        $this->actingAs($this->joko);
        $this->get("/project/{$this->project->id}/faktur")->assertForbidden();
        $this->get('/pengaturan')->assertForbidden();
        $this->put('/pengaturan', $this->settings())->assertForbidden();
    }
}
