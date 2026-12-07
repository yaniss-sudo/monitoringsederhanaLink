<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Package;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ShopTest extends TestCase
{
    use RefreshDatabase;

    private string $key;

    protected function setUp(): void
    {
        parent::setUp();
        $this->key = str_repeat('k', 40);
        config()->set('shop.wids.url', 'http://wids.test/api');
        config()->set('shop.wids.key', $this->key);
        config()->set('shop.telegram.token', null);
    }

    private function package(array $o = []): Package
    {
        return Package::create($o + [
            'name' => '1 Jam', 'duration_minutes' => 60, 'price' => 3000, 'is_active' => true, 'sort_order' => 0,
        ]);
    }

    private function order(array $o = []): Order
    {
        return Order::create($o + [
            'code' => Order::newCode(), 'package_name' => '1 Jam', 'duration_minutes' => 60, 'price' => 3000,
            'customer_name' => 'Budi', 'customer_phone' => '6281234567890', 'status' => Order::PENDING,
        ]);
    }

    private function widsOk(string $code = 'ABC123'): void
    {
        Http::fake([
            'wids.test/api/shop/vouchers' => Http::response([
                'code' => $code, 'status' => 'unused', 'duration_minutes' => 60,
                'remaining_seconds' => null, 'expires_at' => null,
            ], 201),
        ]);
    }

    // ---------- Publik ----------

    public function test_landing_hanya_menampilkan_paket_aktif(): void
    {
        $this->package(['name' => 'Paket Tampil']);
        $this->package(['name' => 'Paket Sembunyi', 'is_active' => false]);

        $this->get('/')->assertOk()->assertSee('Paket Tampil')->assertDontSee('Paket Sembunyi');
    }

    public function test_pesan_membuat_pesanan_dan_menormalkan_nomor(): void
    {
        $p = $this->package();

        $res = $this->post(route('order.store', $p), [
            'customer_name' => 'Budi', 'customer_phone' => '0812-3456-7890',
        ]);

        $order = Order::firstOrFail();
        $res->assertRedirect(route('order.show', $order->code));

        $this->assertSame(12, strlen($order->code));
        $this->assertSame('6281234567890', $order->customer_phone);
        $this->assertSame(3000, $order->price);
        $this->assertSame(60, $order->duration_minutes);
        $this->assertSame('pending', $order->status);
        $this->assertNull($order->voucher_code);
    }

    public function test_nomor_tidak_valid_ditolak(): void
    {
        $p = $this->package();

        $this->post(route('order.store', $p), ['customer_name' => 'Budi', 'customer_phone' => '12345'])
            ->assertSessionHasErrors('customer_phone');

        $this->assertSame(0, Order::count());
    }

    public function test_batas_pesanan_menunggu_per_nomor(): void
    {
        $p = $this->package();
        for ($i = 0; $i < 3; $i++) {
            $this->order();
        }

        $this->post(route('order.store', $p), ['customer_name' => 'Budi', 'customer_phone' => '081234567890'])
            ->assertSessionHasErrors('customer_phone');

        $this->assertSame(3, Order::count());
    }

    public function test_paket_nonaktif_tidak_bisa_dipesan(): void
    {
        $p = $this->package(['is_active' => false]);

        $this->get(route('order.create', $p))->assertNotFound();
        $this->post(route('order.store', $p), ['customer_name' => 'Budi', 'customer_phone' => '081234567890'])
            ->assertNotFound();
    }

    public function test_halaman_pesanan(): void
    {
        $o = $this->order();

        $this->get(route('order.show', $o->code))->assertOk()
            ->assertSee($o->code)->assertSee('Cara membayar');

        $this->get('/pesanan/ZZZZZZZZZZZZ')->assertNotFound();
    }

    public function test_voucher_hanya_tampil_setelah_lunas(): void
    {
        $o = $this->order();
        $this->get(route('order.show', $o->code))->assertDontSee('Kode voucher kamu');

        $o->update(['status' => Order::PAID, 'voucher_code' => 'ABC123']);
        $this->get(route('order.show', $o->code))->assertSee('Kode voucher kamu')->assertSee('ABC123');
    }

    // ---------- Cek sisa waktu ----------

    public function test_cek_sisa_waktu_voucher_aktif(): void
    {
        Http::fake([
            'wids.test/api/shop/vouchers/ABC123' => Http::response([
                'code' => 'ABC123', 'status' => 'active', 'duration_minutes' => 120,
                'remaining_seconds' => 5400, 'expires_at' => now()->addSeconds(5400)->toIso8601String(),
            ], 200),
        ]);

        $this->post(route('check.run'), ['code' => 'abc123'])->assertOk()
            ->assertSee('Sedang aktif')->assertSee('1 jam 30 menit');

        Http::assertSent(fn (HttpRequest $r) => $r->hasHeader('Authorization', 'Bearer ' . $this->key));
    }

    public function test_cek_kode_tidak_ditemukan(): void
    {
        Http::fake(['wids.test/api/shop/vouchers/*' => Http::response(['message' => 'x'], 404)]);

        $this->post(route('check.run'), ['code' => 'NOPE99'])->assertOk()->assertSee('tidak ditemukan');
    }

    public function test_cek_kode_tidak_valid_tidak_menghubungi_wids(): void
    {
        Http::fake();

        $this->post(route('check.run'), ['code' => 'a b!'])->assertSessionHasErrors('code');

        Http::assertNothingSent();
    }

    public function test_cek_saat_wids_bermasalah(): void
    {
        Http::fake(['wids.test/api/shop/vouchers/*' => Http::response([], 500)]);

        $this->post(route('check.run'), ['code' => 'ABC123'])->assertOk()->assertSee('sedang sibuk');
    }

    // ---------- Admin ----------

    public function test_tamu_diarahkan_ke_login(): void
    {
        $o = $this->order();

        $this->get(route('admin.orders'))->assertRedirect(route('login'));
        $this->post(route('admin.orders.confirm', $o))->assertRedirect(route('login'));
        $this->get(route('admin.packages'))->assertRedirect(route('login'));

        $this->assertSame('pending', $o->fresh()->status);
    }

    public function test_konfirmasi_menerbitkan_voucher_di_wids(): void
    {
        $this->widsOk('ABC123');
        $o = $this->order();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.orders.confirm', $o))->assertSessionHas('success');

        $o->refresh();
        $this->assertSame('paid', $o->status);
        $this->assertSame('ABC123', $o->voucher_code);
        $this->assertNotNull($o->paid_at);

        Http::assertSent(fn (HttpRequest $r) =>
            $r->hasHeader('Authorization', 'Bearer ' . $this->key)
            && $r['reference'] === $o->code
            && $r['duration_minutes'] === 60);
    }

    public function test_voucher_gagal_terbit_bisa_diulang(): void
    {
        Http::fake([
            'wids.test/api/shop/vouchers' => Http::sequence()
                ->push(['message' => 'down'], 500)
                ->push(['code' => 'XYZ789'], 201),
        ]);
        $o = $this->order();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.orders.confirm', $o))->assertSessionHas('error');

        $o->refresh();
        $this->assertSame('paid', $o->status);
        $this->assertNull($o->voucher_code);
        $this->assertNotNull($o->voucher_error);

        $this->actingAs($admin)->post(route('admin.orders.retry', $o))->assertSessionHas('success');

        $o->refresh();
        $this->assertSame('XYZ789', $o->voucher_code);
        $this->assertNull($o->voucher_error);
    }

    public function test_konfirmasi_dua_kali_hanya_sekali_ke_wids(): void
    {
        $this->widsOk();
        $o = $this->order();
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.orders.confirm', $o));
        $this->actingAs($admin)->post(route('admin.orders.confirm', $o))->assertSessionHas('error');

        Http::assertSentCount(1);
    }

    public function test_tolak_pesanan(): void
    {
        Http::fake();
        $o = $this->order();

        $this->actingAs(User::factory()->create())
            ->post(route('admin.orders.reject', $o))->assertSessionHas('success');

        $this->assertSame('rejected', $o->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_pesanan_ditolak_tidak_bisa_dikonfirmasi(): void
    {
        Http::fake();
        $o = $this->order(['status' => Order::REJECTED]);

        $this->actingAs(User::factory()->create())
            ->post(route('admin.orders.confirm', $o))->assertSessionHas('error');

        $this->assertSame('rejected', $o->fresh()->status);
        Http::assertNothingSent();
    }

    public function test_kelola_paket(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => '2 Jam', 'duration_minutes' => 120, 'price' => 4000,
        ])->assertSessionHas('success');
        $p = Package::firstOrFail();
        $this->assertTrue($p->is_active);

        // Batas durasi mengikuti WIDS (5 menit - 10080 menit)
        $this->actingAs($admin)->post(route('admin.packages.store'), [
            'name' => 'Terlalu lama', 'duration_minutes' => 20000, 'price' => 1,
        ])->assertSessionHasErrors('duration_minutes');

        $this->actingAs($admin)->patch(route('admin.packages.toggle', $p));
        $this->assertFalse($p->fresh()->is_active);

        $this->actingAs($admin)->delete(route('admin.packages.destroy', $p));
        $this->assertSame(0, Package::count());
    }

    public function test_riwayat_pesanan_aman_saat_paket_dihapus(): void
    {
        $p = $this->package();
        $o = $this->order(['package_id' => $p->id]);

        $this->actingAs(User::factory()->create())->delete(route('admin.packages.destroy', $p));

        $o->refresh();
        $this->assertNull($o->package_id);
        $this->assertSame('1 Jam', $o->package_name);
    }
}
