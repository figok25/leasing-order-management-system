<?php

namespace Tests\Feature\Audit;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Route;
use Tests\Support\LomsFixtures;
use Tests\TestCase;

/**
 * Batch 5: penomoran tahan bentrok, Setting::current() tidak bergantung id=1, kode mati dibuang,
 * kebijakan password seragam, dan angka sidebar dibatasi per Sales.
 */
class Batch5Test extends TestCase
{
    use LomsFixtures, RefreshDatabase;

    // ================================================================ penomoran

    /**
     * Menyisipkan baris pesaing dengan nomor yang sama persis, seolah request lain menang lebih dulu.
     * Mengembalikan penghitung (ArrayObject, dibaca lewat ['n']) agar nilainya ikut berubah.
     *
     * @param  callable|null  $tweak  mengubah kolom unik lain pada baris pesaing agar hanya nomor yang bentrok
     */
    private function competeOnNumber(string $modelClass, string $table, int $times, ?callable $tweak = null): \ArrayObject
    {
        $counter = new \ArrayObject(['n' => 0]);

        $modelClass::creating(function ($model) use ($counter, $table, $times, $tweak) {
            if ($counter['n'] >= $times) {
                return;
            }
            $counter['n'] = $counter['n'] + 1;
            $row = $model->getAttributes() + ['created_at' => now(), 'updated_at' => now()];
            DB::table($table)->insert($tweak ? $tweak($row, $counter['n']) : $row);
        });

        return $counter;
    }

    public function test_order_creation_survives_a_number_collision_with_a_concurrent_request(): void
    {
        $this->seedSetting();
        $admin = $this->makeUser('admin');
        $payload = $this->orderPayload($admin);
        $fired = $this->competeOnNumber(Order::class, 'orders', 1);

        $this->actingAs($admin)->post('/orders', $payload)->assertSessionHasNoErrors()->assertRedirect('/orders');

        $this->assertSame(1, $fired['n'], 'Pesaing harus benar-benar menyisipkan nomor yang sama.');
        $this->assertSame(2, Order::count());
        $this->assertSame(2, Order::distinct()->count('order_number'));
        $this->assertSame(1, Order::whereHas('timelines')->count(), 'Order milik request kita tetap mendapat timeline-nya.');
    }

    public function test_order_creation_gives_up_after_five_collisions_instead_of_looping_forever(): void
    {
        $this->seedSetting();
        $admin = $this->makeUser('admin');
        $fired = $this->competeOnNumber(Order::class, 'orders', 99);

        try {
            Order::createWithNumber($this->orderPayload($admin) + ['status' => 'draft']);
            $this->fail('Seharusnya melempar UniqueConstraintViolationException.');
        } catch (UniqueConstraintViolationException) {
            $this->assertSame(5, $fired['n']);
        }
    }

    public function test_customer_creation_survives_a_number_collision(): void
    {
        $admin = $this->makeUser('admin');
        $fired = $this->competeOnNumber(Customer::class, 'customers', 1, fn (array $row, int $n) => ['nik' => '9999'.str_pad((string) $n, 12, '0', STR_PAD_LEFT)] + $row);

        $this->actingAs($admin)->post('/customers', ['nik' => '3578123456789012', 'name' => 'Baru', 'phone' => '0812'])
            ->assertSessionHasNoErrors()->assertRedirect('/customers');

        $this->assertSame(1, $fired['n']);
        $this->assertSame(1, Customer::where('nik', '3578123456789012')->count());
        $this->assertSame(Customer::count(), Customer::distinct()->count('customer_number'));
    }

    public function test_numbers_do_not_repeat_after_a_hard_delete(): void
    {
        $this->seedSetting();
        $admin = $this->makeUser('admin');
        foreach ([1, 2, 3] as $i) {
            $this->actingAs($admin)->post('/orders', $this->orderPayload($admin))->assertSessionHasNoErrors();
        }
        $this->assertSame(['ORD0001', 'ORD0002', 'ORD0003'], Order::orderBy('id')->pluck('order_number')->all());

        // Hapus permanen order pertama: jumlah baris turun, tapi nomor baru tidak boleh memakai nomor yang masih ada.
        Order::where('order_number', 'ORD0001')->first()->forceDelete();
        $this->actingAs($admin)->post('/orders', $this->orderPayload($admin))->assertSessionHasNoErrors();

        $this->assertSame(3, Order::count());
        $this->assertSame(3, Order::distinct()->count('order_number'));
        $this->assertContains('ORD0004', Order::pluck('order_number')->all());
    }

    // ================================================================ Setting::current()

    public function test_setting_current_does_not_depend_on_id_1(): void
    {
        Setting::query()->delete();
        DB::table('settings')->insert(['id' => 7, 'dealer_name' => 'Dealer Tujuh', 'order_number_format' => 'INV{000}', 'created_at' => now(), 'updated_at' => now()]);

        foreach (range(1, 3) as $_) {
            $this->assertSame(7, Setting::current()->id);
        }
        $this->assertSame(1, Setting::count(), 'Memanggil current() tidak boleh menambah baris.');
        $this->assertSame('INV{000}', Setting::current()->order_number_format);
    }

    public function test_setting_current_creates_one_default_row_with_database_defaults_when_empty(): void
    {
        Setting::query()->delete();

        $first = Setting::current();
        $second = Setting::current();

        $this->assertSame(1, Setting::count());
        $this->assertSame($first->id, $second->id);
        $this->assertSame('Dealer Saya', $first->dealer_name);
        $this->assertSame('ORD{0000}', $first->order_number_format, 'Nilai default kolom harus ikut termuat.');
    }

    public function test_setting_current_returns_the_oldest_row_if_several_exist(): void
    {
        Setting::query()->delete();
        foreach ([9, 3, 5] as $id) {
            DB::table('settings')->insert(['id' => $id, 'dealer_name' => "Dealer {$id}", 'order_number_format' => 'ORD{0000}', 'created_at' => now(), 'updated_at' => now()]);
        }
        $this->assertSame(3, Setting::current()->id);
    }

    public function test_default_settings_row_exists_right_after_migrating(): void
    {
        $this->assertGreaterThanOrEqual(1, Setting::count());
        $this->assertNotEmpty(Setting::current()->order_number_format);
    }

    public function test_settings_page_still_saves_to_the_existing_row(): void
    {
        Setting::query()->delete();
        DB::table('settings')->insert(['id' => 4, 'dealer_name' => 'Lama', 'order_number_format' => 'ORD{0000}', 'created_at' => now(), 'updated_at' => now()]);
        $admin = $this->makeUser('admin');
        $this->actingAs($admin)->put('/settings', ['dealer_name' => 'Dealer Baru', 'order_number_format' => 'SO{000}'])->assertSessionHasNoErrors();
        $this->assertSame(1, Setting::count());
        $this->assertSame('Dealer Baru', Setting::find(4)->dealer_name);
    }

    // ================================================================ kode mati

    public function test_removed_endpoints_stay_unreachable_while_login_and_password_reset_still_work(): void
    {
        foreach (['/register', '/profile', '/verify-email', '/confirm-password', '/'.'email/verification-notification'] as $url) {
            $this->get($url)->assertNotFound();
        }
        $this->actingAs($this->makeUser('admin'))->get('/profile')->assertNotFound();
        auth()->logout();

        foreach (['/login', '/forgot-password', '/reset-password/token-apa-saja'] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_every_route_name_used_in_views_actually_exists(): void
    {
        $missing = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.php')) {
                continue;
            }
            preg_match_all('/(?<![>\w])route\(\s*[\'"]([\w.\-]+)[\'"]/', file_get_contents($file->getPathname()), $m);
            foreach (array_unique($m[1]) as $name) {
                if (! Route::has($name)) {
                    $missing[] = str_replace(resource_path('views').DIRECTORY_SEPARATOR, '', $file->getPathname()).' -> '.$name;
                }
            }
        }
        $this->assertSame([], $missing, "View merujuk route yang tidak ada:\n".implode("\n", $missing));
    }

    // ================================================================ password

    public function test_admin_created_users_need_a_strong_enough_password(): void
    {
        $admin = $this->makeUser('admin');
        $base = ['name' => 'N', 'role' => 'sales', 'is_active' => 1];
        $cases = [
            'abc12' => 'Password minimal 8 karakter.',
            'abcdefgh' => 'Password harus mengandung angka.',
            '12345678' => 'Password harus mengandung huruf.',
        ];
        $i = 0;
        foreach ($cases as $bad => $message) {
            $this->actingAs($admin)->post('/users', $base + ['email' => 'p'.(++$i).'@loms.test', 'password' => (string) $bad])  // kunci '12345678' jadi integer di PHP
                ->assertSessionHasErrors(['password' => $message]);
        }
        $this->assertSame(1, User::count());

        $this->actingAs($admin)->post('/users', $base + ['email' => 'ok@loms.test', 'password' => 'abcd1234'])->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/login', ['email' => 'ok@loms.test', 'password' => 'abcd1234'])->assertRedirect('/dashboard');
    }

    public function test_changing_a_password_follows_the_same_policy_and_blank_keeps_the_old_one(): void
    {
        $admin = $this->makeUser('admin');
        $u = $this->makeUser('sales', ['email' => 'ubah@loms.test']);
        $row = fn (array $over) => ['name' => 'N', 'email' => 'ubah@loms.test', 'role' => 'sales', 'is_active' => 1] + $over;

        $this->actingAs($admin)->put("/users/{$u->id}", $row(['password' => 'pendek1']))->assertSessionHasErrors('password');
        $this->actingAs($admin)->put("/users/{$u->id}", $row(['password' => '']))->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/login', ['email' => 'ubah@loms.test', 'password' => 'password'])->assertRedirect('/dashboard');

        auth()->logout();
        $this->actingAs($admin)->put("/users/{$u->id}", $row(['password' => 'baru12345']))->assertSessionHasNoErrors();
        auth()->logout();
        $this->post('/login', ['email' => 'ubah@loms.test', 'password' => 'baru12345'])->assertRedirect('/dashboard');
    }

    public function test_password_reset_flow_uses_the_same_policy(): void
    {
        $u = $this->makeUser('sales', ['email' => 'lupa@loms.test']);
        $token = Password::createToken($u);
        $payload = fn (string $p) => ['token' => $token, 'email' => 'lupa@loms.test', 'password' => $p, 'password_confirmation' => $p];

        $this->post('/reset-password', $payload('pendek'))->assertSessionHasErrors('password');
        $this->post('/reset-password', $payload('hurufsaja'))->assertSessionHasErrors('password');
        $this->post('/reset-password', $payload('Kuat12345'))->assertSessionHasNoErrors()->assertRedirect('/login');

        $this->post('/login', ['email' => 'lupa@loms.test', 'password' => 'Kuat12345'])->assertRedirect('/dashboard');
    }

    // ================================================================ sidebar

    private function sidebarBadge(string $html): ?string
    {
        return preg_match('/bg-red-500 text-white text-\[10px\][^>]*>\s*([\d+]+)\s*</', $html, $m) ? $m[1] : null;
    }

    public function test_sidebar_pending_badge_counts_only_orders_the_user_may_see(): void
    {
        $a = $this->makeUser('sales');
        $b = $this->makeUser('sales');
        foreach (range(1, 2) as $_) {
            $this->makeOrder($a, ['status' => 'pending']);
        }
        foreach (range(1, 3) as $_) {
            $this->makeOrder($b, ['status' => 'pending']);
        }
        $this->makeOrder($b, ['status' => 'draft']);

        $this->assertSame('2', $this->sidebarBadge($this->actingAs($a)->get('/dashboard')->assertOk()->getContent()));
        $this->assertSame('3', $this->sidebarBadge($this->actingAs($b)->get('/dashboard')->getContent()));
        $this->assertSame('5', $this->sidebarBadge($this->actingAs($this->makeUser('admin'))->get('/dashboard')->getContent()));
        $this->assertSame('5', $this->sidebarBadge($this->actingAs($this->makeUser('supervisor'))->get('/dashboard')->getContent()));

        $none = $this->makeUser('sales');
        $this->assertNull($this->sidebarBadge($this->actingAs($none)->get('/dashboard')->getContent()));
    }

    public function test_login_page_renders_for_guests_with_the_sidebar_composer_untouched(): void
    {
        $this->get('/login')->assertOk();
    }
}
