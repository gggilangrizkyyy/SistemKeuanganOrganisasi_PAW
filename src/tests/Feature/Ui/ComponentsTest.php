<?php

namespace Tests\Feature\Ui;

use Illuminate\Support\Facades\Blade;
use Illuminate\Support\MessageBag;
use Illuminate\Support\ViewErrorBag;
use Tests\TestCase;

class ComponentsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        view()->share('errors', new ViewErrorBag);
    }

    public function test_status_badge_renders_text_and_icon_for_every_status(): void
    {
        $cases = [
            'draft' => ['Draft', 'bi-pencil-square'],
            'menunggu_verifikasi' => ['Menunggu Verifikasi', 'bi-hourglass-split'],
            'terverifikasi' => ['Terverifikasi', 'bi-check-circle-fill'],
            'ditolak' => ['Ditolak', 'bi-x-circle-fill'],
        ];

        foreach ($cases as $status => [$label, $icon]) {
            $html = Blade::render('<x-status-badge :status="$status" />', ['status' => $status]);

            $this->assertStringContainsString($label, $html);
            $this->assertStringContainsString($icon, $html);
        }
    }

    public function test_kpi_card_renders_negative_state_alert(): void
    {
        $html = Blade::render(
            '<x-kpi-card label="Saldo" value="-Rp 5.000" variant="primary" :negative="true" />',
        );

        $this->assertStringContainsString('kpi-card--negative', $html);
        $this->assertStringContainsString('Saldo kas saat ini negatif', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_empty_state_renders_inbox_icon_and_message(): void
    {
        $html = Blade::render(
            '<x-empty-state title="Belum ada transaksi" message="Coba ubah filter." />',
        );

        $this->assertStringContainsString('bi-inbox', $html);
        $this->assertStringContainsString('Belum ada transaksi', $html);
        $this->assertStringContainsString('Coba ubah filter.', $html);
    }

    public function test_filter_bar_collapses_on_mobile_only(): void
    {
        $html = Blade::render('<x-filter-bar id="filterDemo" />');

        $this->assertStringContainsString('data-bs-toggle="collapse"', $html);
        $this->assertStringContainsString('data-bs-target="#filterDemo"', $html);
        $this->assertStringContainsString('collapse d-lg-block', $html);
        $this->assertStringContainsString('id="filterDemo"', $html);
    }

    public function test_amount_field_uses_rupiah_prefix_and_accessible_error(): void
    {
        $errors = new ViewErrorBag;
        $errors->put('default', new MessageBag(['amount' => ['Nominal wajib diisi.']]));
        view()->share('errors', $errors);

        $html = Blade::render('<x-form.amount name="amount" label="Nominal" required />');

        $this->assertStringContainsString('input-group has-validation', $html);
        $this->assertStringContainsString('input-group-text', $html);
        $this->assertStringContainsString('Rp', $html);
        $this->assertStringContainsString('type="number"', $html);
        $this->assertStringContainsString('min="0.01"', $html);
        $this->assertMatchesRegularExpression('/text-end tabular-nums\s+is-invalid/', $html);
        $this->assertStringContainsString('Nominal wajib diisi.', $html);
        $this->assertStringContainsString('role="alert"', $html);
    }

    public function test_table_wrapper_is_responsive_and_supports_numeric_cells(): void
    {
        $html = Blade::render(<<<'BLADE'
            <x-table>
                <thead><tr><th>Tanggal</th><th class="text-end">Nominal</th></tr></thead>
                <tbody><tr><td>02-10-2026</td><td class="text-end tabular-nums">Rp 1.000</td></tr></tbody>
            </x-table>
        BLADE);

        $this->assertStringContainsString('table-responsive', $html);
        $this->assertStringContainsString('table table-hover align-middle', $html);
        $this->assertStringContainsString('text-end tabular-nums', $html);
    }

    public function test_reason_modal_has_live_counter_and_disabled_submit(): void
    {
        $html = Blade::render(
            '<x-confirm-reason-modal id="rejectModal" title="Tolak Transaksi" :action="\'/transactions/1/reject\'" field="rejection_reason" field-label="Alasan penolakan" />',
        );

        $this->assertStringContainsString('data-reason-modal', $html);
        $this->assertStringContainsString('data-min-length="10"', $html);
        $this->assertStringContainsString('name="rejection_reason"', $html);
        $this->assertStringContainsString('minlength="10"', $html);
        $this->assertStringContainsString('0 / 10 karakter minimal', $html);
        $this->assertStringContainsString('data-reason-submit', $html);
        $this->assertStringContainsString('disabled', $html);
    }

    public function test_rupiah_blade_directive_formats_amounts(): void
    {
        $this->assertSame('Rp 1.250.000', trim(Blade::render('@rupiah(1250000)')));
    }
}
