<?php

namespace Tests\Unit;

use App\Support\Format;
use PHPUnit\Framework\TestCase;

class FormatTest extends TestCase
{
    public function test_rupiah(): void
    {
        $this->assertSame('Rp3.000', Format::rupiah(3000));
        $this->assertSame('Rp1.250.000', Format::rupiah(1250000));
    }

    public function test_durasi(): void
    {
        $this->assertSame('30 menit', Format::duration(30));
        $this->assertSame('1 jam', Format::duration(60));
        $this->assertSame('1 jam 30 menit', Format::duration(90));
        $this->assertSame('1 hari', Format::duration(1440));
        $this->assertSame('7 hari', Format::duration(10080));
    }

    public function test_sisa_waktu(): void
    {
        $this->assertSame('0 menit', Format::remaining(0));
        $this->assertSame('1 menit', Format::remaining(20));
        $this->assertSame('1 jam 30 menit', Format::remaining(5400));
        $this->assertSame('1 hari 2 jam 3 menit', Format::remaining(86400 + 7200 + 180));
    }

    public function test_nomor_telepon(): void
    {
        $this->assertSame('6281234567890', Format::phone('0812-3456-7890'));
        $this->assertSame('6281234567890', Format::phone('+62 812 3456 7890'));
        $this->assertSame('6281234567890', Format::phone('6281234567890'));
        $this->assertNull(Format::phone('12345'));
        $this->assertNull(Format::phone('021 2345 678'));
        $this->assertNull(Format::phone('abc'));
    }
}
