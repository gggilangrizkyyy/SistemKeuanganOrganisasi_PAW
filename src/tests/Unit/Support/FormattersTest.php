<?php

namespace Tests\Unit\Support;

use App\Support\Formatters;
use PHPUnit\Framework\TestCase;

class FormattersTest extends TestCase
{
    public function test_rupiah_formats_whole_amounts(): void
    {
        $this->assertSame('Rp 1.250.000', Formatters::rupiah(1250000));
        $this->assertSame('Rp 0', Formatters::rupiah(0));
        $this->assertSame('Rp 10.000', Formatters::rupiah('10000'));
    }

    public function test_rupiah_formats_negative_and_decimal_amounts(): void
    {
        $this->assertSame('-Rp 5.000', Formatters::rupiah(-5000));
        $this->assertSame('Rp 1.250.000,50', Formatters::rupiah(1250000.5));
    }

    public function test_rupiah_returns_dash_for_empty_values(): void
    {
        $this->assertSame('—', Formatters::rupiah(null));
        $this->assertSame('—', Formatters::rupiah(''));
    }

    public function test_date_formats_as_dd_mm_yyyy(): void
    {
        $this->assertSame('02-10-2026', Formatters::date('2026-10-02'));
    }

    public function test_date_returns_dash_for_empty_or_invalid_values(): void
    {
        $this->assertSame('—', Formatters::date(null));
        $this->assertSame('—', Formatters::date('bukan-tanggal'));
    }

    public function test_date_time_includes_hours_and_minutes(): void
    {
        $this->assertSame('02-10-2026 14:30', Formatters::dateTime('2026-10-02 14:30:00'));
    }
}
