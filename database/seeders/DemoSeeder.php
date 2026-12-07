<?php

namespace Database\Seeders;

use App\Actions\ApproveLoan;
use App\Actions\CheckoutSale;
use App\Actions\PayInstallment;
use App\Actions\ReceiveGoods;
use App\Actions\VoidSale;
use App\Exceptions\PosTransactionException;
use App\Models\CashDrawer;
use App\Models\CashOutTransaction;
use App\Models\Category;
use App\Models\Location;
use App\Models\Pinjaman;
use App\Models\Product;
use App\Models\SalesTransaction;
use App\Models\SellingPrice;
use App\Models\SimpananDepositRequest;
use App\Models\Stock;
use App\Models\StockOpname;
use App\Models\Unit;
use App\Models\User;
use App\Support\Audit;
use App\Support\Demo;
use App\Support\Simpanan;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

/**
 * A koperasi that has been running for a few months, for the public demo / portfolio:
 * the demo accounts from App\Support\Demo, more members and a second cashier, real-looking
 * products, goods received, three weeks of sales, savings, loans with paid, due and late
 * installments, cash-out requests, a voided sale and a stock count.
 *
 * Everything goes through the app's own actions at a past time (Carbon::setTestNow), so stock,
 * balances, reports and the audit log agree with each other exactly as if people had used the app.
 * Needs the base seeders (roles, locations, categories, units, koperasi account) first.
 * Run with `php artisan koperasi:demo`.
 */
class DemoSeeder extends Seeder
{
    private User $admin;
    private User $kasir;
    private User $kasir2;
    private User $demoMember;
    /** @var array<int, User> */
    private array $members = [];
    /** @var array<string, Product> */
    private array $products = [];
    /** @var array<int, int> product_id => cost price from the supplier (Rp) */
    private array $costs = [];
    private Location $lantai1;
    private Location $lantai2;
    /** The real today, taken before any time travel: every event is placed relative to it. */
    private Carbon $today;
    /** The real time when seeding started: nothing is placed after it. */
    private Carbon $now;

    public function run(): void
    {
        mt_srand(2026); // same demo every time
        $this->today = Carbon::today();
        $this->now = Carbon::now();

        try {
            $this->at(-120, '08:00', fn () => $this->createPeople());
            $this->at(-62, '09:00', fn () => $this->createProducts());
            $this->openingCash();
            $this->savings();
            $this->stockIn();
            $this->loans();
            $this->sales();
            $this->afterSales();
        } finally {
            Carbon::setTestNow();
            Auth::forgetUser();
        }
    }

    /** Run $callback as if it were $daysAgo days ago at $time (WIB), signed in as $user. */
    private function at(int $daysAgo, string $time, callable $callback, ?User $user = null): mixed
    {
        // Never in the future: "today" events planned for later than now happen a minute ago.
        Carbon::setTestNow(min($this->today->copy()->addDays($daysAgo)->setTimeFromTimeString($time), $this->now->copy()->subMinute()));
        $user ??= $this->admin ?? null;
        $user ? Auth::setUser($user) : Auth::forgetUser();

        return $callback();
    }

    private function createPeople(): void
    {
        $this->admin = $this->person('9001', 'Admin Demo', 'Admin', 'admin.demo');
        $this->kasir = $this->person('9002', 'Kasir Demo', 'Kasir', 'kasir.demo');
        $this->demoMember = $this->person('9003', 'Anggota Demo', 'Anggota', 'anggota.demo');
        $this->kasir2 = $this->person('9101', 'Siti Rahmawati', 'Kasir', 'siti.rahmawati', '081311110001', false);

        $names = ['Budi Santoso', 'Dewi Lestari', 'Agus Prasetyo', 'Rina Wulandari', 'Hendra Gunawan',
            'Maya Sari', 'Joko Susilo', 'Fitri Handayani', 'Rudi Hartono', 'Nur Aisyah'];
        foreach ($names as $i => $name) {
            $nrp = (string) (9201 + $i);
            $this->members[] = $this->person($nrp, $name, 'Anggota', str_replace(' ', '.', strtolower($name)), '0812' . str_pad((string) (55500000 + $i * 731), 8, '0', STR_PAD_LEFT), false);
        }
        $this->members[] = $this->demoMember;
    }

    private function person(string $nrp, string $name, string $role, string $username, ?string $phone = null, bool $demo = true): User
    {
        $user = User::create([
            'nrp' => $nrp,
            'username' => $username,
            'email' => $username . '@demo.koperasi.local',
            // Shared demo accounts use the public demo password; the others get one nobody knows.
            'password' => Hash::make($demo ? Demo::PASSWORD : \Illuminate\Support\Str::random(32)),
            'full_name' => $name,
            'phone' => $phone ?? '0813' . substr($nrp, -4) . '0000',
            'join_date' => now()->subDays(mt_rand(0, 30))->toDateString(),
            'is_active' => true,
        ]);
        $user->assignRole($role);
        if ($role === 'Anggota') {
            $user->ensureMemberWallets();
        }

        return $user;
    }

    private function createProducts(): void
    {
        $this->lantai1 = Location::where('location_name', 'Kantin Lantai 1')->firstOrFail();
        $this->lantai2 = Location::where('location_name', 'Kantin Lantai 2')->firstOrFail();

        $category = fn (string $name) => Category::firstOrCreate(['category_name' => $name], ['description' => $name])->category_id;
        $unit = fn (string $name) => Unit::firstOrCreate(['unit_name' => $name], ['description' => $name])->unit_id;

        // name => [category, unit, cost price (Rp), minimum stock]
        $catalog = [
            'Nasi Goreng Spesial' => ['Makanan', 'Pcs', 11000, 5],
            'Nasi Ayam Geprek' => ['Makanan', 'Pcs', 12000, 5],
            'Mie Goreng Telur' => ['Makanan', 'Pcs', 8500, 5],
            'Soto Ayam' => ['Makanan', 'Pcs', 10000, 5],
            'Roti Bakar Cokelat' => ['Makanan', 'Pcs', 6500, 5],
            'Indomie Goreng' => ['Makanan', 'Pcs', 2800, 24],
            'Indomie Kuah Soto' => ['Makanan', 'Pcs', 2700, 24],
            'Kopi Hitam' => ['Minuman', 'Pcs', 2500, 10],
            'Kopi Susu Gula Aren' => ['Minuman', 'Pcs', 7000, 10],
            'Es Teh Manis' => ['Minuman', 'Pcs', 1500, 10],
            'Teh Botol Sosro 450ml' => ['Minuman', 'Pcs', 4200, 12],
            'Aqua 600ml' => ['Minuman', 'Pcs', 2600, 24],
            'Le Minerale 1,5L' => ['Minuman', 'Pcs', 5000, 12],
            'Pocari Sweat 500ml' => ['Minuman', 'Pcs', 6200, 12],
            'Susu Ultra Cokelat 250ml' => ['Minuman', 'Pcs', 5300, 12],
            'Chitato Sapi Panggang 68g' => ['Snack', 'Pcs', 9000, 10],
            'Taro Net 65g' => ['Snack', 'Pcs', 6000, 10],
            'Beng-Beng' => ['Snack', 'Pcs', 2200, 20],
            'Oreo 133g' => ['Snack', 'Pcs', 7600, 10],
            'Roti Sari Roti Cokelat' => ['Snack', 'Pcs', 4800, 10],
            'Kacang Garuda 100g' => ['Snack', 'Pcs', 8000, 10],
            'Pulpen Standard AE7' => ['Alat Tulis', 'Pcs', 2000, 20],
            'Buku Tulis Sidu 38 Lbr' => ['Alat Tulis', 'Pcs', 3500, 20],
            'Pensil 2B Faber-Castell' => ['Alat Tulis', 'Pcs', 3000, 15],
            'Map Plastik Kancing' => ['Alat Tulis', 'Pcs', 2500, 15],
            'Baterai ABC AA (2 pcs)' => ['Elektronik', 'Pack', 9000, 6],
            'Kabel Data USB-C' => ['Elektronik', 'Pcs', 18000, 4],
            'Masker Medis (isi 5)' => ['Lainnya', 'Pack', 4000, 10],
            'Tisu Paseo 250 lembar' => ['Lainnya', 'Pack', 11000, 6],
            'Sabun Cuci Tangan 250ml' => ['Lainnya', 'Pcs', 9500, 6],
        ];

        $n = 1;
        foreach ($catalog as $name => [$cat, $u, $cost, $min]) {
            $product = Product::create([
                'product_code' => 'KP' . str_pad((string) $n++, 3, '0', STR_PAD_LEFT),
                'barcode' => '899' . str_pad((string) mt_rand(1000000000, 9999999999), 10, '0', STR_PAD_LEFT),
                'product_name' => $name,
                'category_id' => $category($cat),
                'unit_id' => $unit($u),
                'is_stock_item' => true,
                'product_type' => 'retail',
                'minimum_stock' => $min,
                'track_expiry' => false,
                'is_active' => true,
            ]);
            $this->products[$name] = $product;
            $this->costs[$product->product_id] = $cost;
        }

        // Selling price per canteen: cost + about 25%, rounded up to Rp 500.
        foreach ($this->products as $product) {
            $price = (int) (ceil($this->costs[$product->product_id] * 1.25 / 500) * 500);
            foreach ([$this->lantai1, $this->lantai2] as $location) {
                SellingPrice::create([
                    'product_id' => $product->product_id,
                    'location_id' => $location->location_id,
                    'selling_price' => $price,
                    'discount' => 0,
                    'average_price' => $this->costs[$product->product_id],
                ]);
            }
        }

        // A promotion at Lantai 2, edited later so the audit log shows the old and new value.
        $this->at(-10, '07:15', function () {
            foreach (['Kopi Susu Gula Aren', 'Roti Bakar Cokelat'] as $name) {
                SellingPrice::where('product_id', $this->products[$name]->product_id)
                    ->where('location_id', $this->lantai2->location_id)
                    ->first()
                    ->update(['discount' => 10]);
            }
        });
    }

    private function openingCash(): void
    {
        $this->at(-90, '10:00', function () {
            $wallet = User::where('username', 'koperasi')->firstOrFail()->getWallet('utama');
            $wallet->deposit(5_000_000, ['description' => 'Modal awal koperasi', 'action_by_user_id' => $this->admin->user_id, 'action_by_user_name' => $this->admin->full_name]);
            Audit::log('kas.setor', 'Menyetor ke kas koperasi Rp 5.000.000: Modal awal koperasi');
        });
    }

    private function savings(): void
    {
        $pokok = (int) config('koperasi.simpanan_pokok', 100000);
        $wajib = (int) config('koperasi.simpanan_wajib', 50000);

        foreach ($this->members as $i => $member) {
            // Simpanan pokok when joining, recorded by the admin.
            $this->at(-100 + $i, '09:30', fn () => $this->topUp($member, 'pokok', $pokok, null, 'Setoran saat mendaftar'));

            // Simpanan wajib for the last three months; two members have not paid this month yet.
            foreach ([2, 1, 0] as $monthsAgo) {
                if ($monthsAgo === 0 && in_array($i, [3, 7], true)) {
                    continue;
                }
                $period = $this->today->copy()->startOfMonth()->subMonthsNoOverflow($monthsAgo);
                $day = min(-1, -($monthsAgo * 30) + 5 - ($i % 4));
                $this->at($day, '10:' . str_pad((string) (10 + $i), 2, '0', STR_PAD_LEFT), function () use ($member, $wajib, $period) {
                    $request = SimpananDepositRequest::create(['user_id' => $member->user_id, 'amount' => $wajib, 'kind' => 'wajib', 'period' => $period->toDateString(), 'notes' => 'Transfer bank']);
                    SimpananDepositRequest::approve($request->deposit_request_id, $this->admin);
                }, $member);
            }

            // Some voluntary savings.
            if ($i % 3 === 0) {
                $this->at(-40 + $i, '13:00', fn () => $this->topUp($member, 'sukarela', 250_000 + 50_000 * ($i % 5), null, 'Tabungan'));
            }
        }

        // Waiting for the admin: two deposits, and one rejected earlier.
        $this->at(-1, '16:20', fn () => SimpananDepositRequest::create(['user_id' => $this->demoMember->user_id, 'amount' => 150_000, 'kind' => 'sukarela', 'notes' => 'Bukti transfer menyusul']), $this->demoMember);
        $this->at(0, '07:45', fn () => SimpananDepositRequest::create(['user_id' => $this->members[3]->user_id, 'amount' => $wajib, 'kind' => 'wajib', 'period' => now()->startOfMonth()->toDateString(), 'notes' => 'Transfer BRI']), $this->members[3]);
        $this->at(-6, '11:00', function () {
            $request = SimpananDepositRequest::create(['user_id' => $this->members[5]->user_id, 'amount' => 300_000, 'kind' => 'sukarela', 'notes' => 'Transfer']);
            SimpananDepositRequest::reject($request->deposit_request_id, $this->admin, 'Dana belum masuk ke rekening koperasi');
        });
    }

    private function topUp(User $member, string $kind, int $amount, ?Carbon $period, string $notes): void
    {
        $member->getWallet('simpanan')->deposit($amount, Simpanan::meta($kind, $period, $notes, ['action_by_user_id' => $this->admin->user_id]));
        Audit::log('simpanan.top_up', 'Mencatat ' . Simpanan::label($kind) . ' Rp ' . number_format($amount, 0, ',', '.') . ' untuk ' . $member->full_name, $member);
    }

    private function stockIn(): void
    {
        // Opening stock, then weekly restocks of what sells most.
        foreach ([[$this->lantai1, -60], [$this->lantai2, -59]] as [$location, $day]) {
            $this->at($day, '08:00', fn () => $this->receive($location, array_keys($this->products), 'SJ-AWAL-' . $location->location_id, fn ($p) => $p->minimum_stock * 4, 1.0));
        }
        $fastMovers = ['Nasi Goreng Spesial', 'Nasi Ayam Geprek', 'Mie Goreng Telur', 'Kopi Hitam', 'Kopi Susu Gula Aren', 'Es Teh Manis', 'Aqua 600ml', 'Indomie Goreng', 'Teh Botol Sosro 450ml', 'Beng-Beng', 'Roti Sari Roti Cokelat'];
        foreach ([-21, -14, -7] as $n => $day) {
            foreach ([$this->lantai1, $this->lantai2] as $location) {
                // Suppliers raise prices a little over time: the average cost moves with it.
                $this->at($day, '07:30', fn () => $this->receive($location, $fastMovers, 'SJ-' . now()->format('ymd') . '-' . $location->location_id, fn ($p) => $p->minimum_stock * 2, 1 + 0.02 * ($n + 1)));
            }
        }
    }

    private function receive(Location $location, array $names, string $reference, callable $quantity, float $costFactor): void
    {
        $items = [];
        foreach ($names as $name) {
            $product = $this->products[$name];
            $items[] = ['product_id' => $product->product_id, 'quantity' => (int) $quantity($product), 'price' => (int) round($this->costs[$product->product_id] * $costFactor)];
        }
        ReceiveGoods::handle($location->location_id, today()->toDateString(), $reference, $items, $this->admin);
    }

    private function loans(): void
    {
        // [member, amount, tenor, purpose, approved days ago, installments paid]
        $plan = [
            [0, 3_000_000, 12, 'Biaya sekolah anak', -100, 3],
            [1, 1_500_000, 3, 'Perbaikan motor', -110, 3],          // paid off
            [2, 2_500_000, 10, 'Renovasi dapur', -78, 1],           // one installment late
            [4, 1_000_000, 6, 'Modal jualan online', -50, 1],
            [10, 2_000_000, 6, 'Biaya kesehatan', -40, 1],          // Anggota Demo
        ];
        foreach ($plan as [$m, $amount, $tenor, $purpose, $approvedAt, $paid]) {
            $member = $this->members[$m];
            $loan = $this->at($approvedAt - 2, '14:00', fn () => Pinjaman::create([
                'user_id' => $member->user_id, 'loan_amount' => $amount, 'interest_rate' => 12, 'tenor_months' => $tenor,
                'loan_type' => 'regular', 'loan_purpose' => $purpose, 'loan_date' => today(), 'status' => 'pending',
                'is_blocked' => false, 'total_paid' => 0, 'remaining_balance' => $amount,
            ]), $member);
            $this->at($approvedAt, '09:00', fn () => ApproveLoan::handle($loan->pinjaman_id, $this->admin));

            // Each installment is paid a few days before it is due.
            foreach ($loan->fresh()->angsuran()->orderBy('due_date')->limit($paid)->get() as $installment) {
                $due = Carbon::parse($installment->due_date);
                $daysAgo = (int) floor($this->today->diffInDays($due->copy()->subDays(3), false));
                $this->at(min($daysAgo, 0), '12:30', fn () => PayInstallment::handle($loan->pinjaman_id, $member->fresh()), $member);
            }
        }

        // Waiting for approval.
        $this->at(-2, '15:10', fn () => Pinjaman::create([
            'user_id' => $this->members[6]->user_id, 'loan_amount' => 5_000_000, 'interest_rate' => 12, 'tenor_months' => 12,
            'loan_type' => 'business', 'loan_purpose' => 'Tambahan modal warung', 'loan_date' => today(), 'status' => 'pending',
            'is_blocked' => false, 'total_paid' => 0, 'remaining_balance' => 5_000_000,
        ]), $this->members[6]);
    }

    private function sales(): void
    {
        $names = array_keys($this->products);
        $weights = [
            'Nasi Goreng Spesial' => 6, 'Nasi Ayam Geprek' => 6, 'Mie Goreng Telur' => 4, 'Soto Ayam' => 3, 'Roti Bakar Cokelat' => 2,
            'Kopi Hitam' => 6, 'Kopi Susu Gula Aren' => 5, 'Es Teh Manis' => 7, 'Aqua 600ml' => 7, 'Teh Botol Sosro 450ml' => 4,
            'Indomie Goreng' => 3, 'Beng-Beng' => 3, 'Roti Sari Roti Cokelat' => 2,
        ];
        $pool = [];
        foreach ($names as $name) {
            $pool = array_merge($pool, array_fill(0, $weights[$name] ?? 1, $name));
        }

        for ($day = -20; $day <= 0; $day++) {
            $date = $this->today->copy()->addDays($day);
            if ($date->isSunday()) {
                continue;
            }
            $shifts = [[$this->kasir, $this->lantai1, mt_rand(5, 8)]];
            if (!$date->isSaturday()) {
                $shifts[] = [$this->kasir2, $this->lantai2, mt_rand(3, 6)];
            }

            foreach ($shifts as [$cashier, $location, $count]) {
                // Today: only the part of the day that has already happened.
                if ($date->copy()->setTime(7, 0)->gt($this->now)) {
                    continue;
                }
                $drawer = $this->at($day, '07:00', fn () => CashDrawer::create([
                    'user_id' => $cashier->user_id, 'location_id' => $location->location_id, 'opening_balance' => 200_000,
                    'shift_date' => today(), 'shift_start' => now(), 'status' => 'open',
                ]), $cashier);

                for ($t = 0; $t < $count; $t++) {
                    $minutes = 7 * 60 + 15 + (int) round($t * (420 / $count)) + mt_rand(0, 25);
                    $time = sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
                    if ($date->copy()->setTimeFromTimeString($time)->gt($this->now)) {
                        break;
                    }
                    $this->at($day, $time, fn () => $this->sell($drawer, $pool, $cashier), $cashier);
                }

                // Close the shift: cash in the drawer = opening balance + completed cash sales.
                $this->at($day, '15:30', function () use ($drawer) {
                    $cashSales = SalesTransaction::where('drawer_id', $drawer->drawer_id)->where('payment_method', 'cash')->where('status', 'completed')->sum('total_amount');
                    $drawer->update(['shift_end' => now(), 'closing_balance' => $drawer->opening_balance + $cashSales, 'status' => 'closed']);
                }, $cashier);
            }
        }
    }

    private function sell(CashDrawer $drawer, array $pool, User $cashier): void
    {
        $cart = [];
        foreach (range(1, mt_rand(1, 3)) as $_) {
            $product = $this->products[$pool[array_rand($pool)]];
            $cart[$product->product_id] = ['product_id' => $product->product_id, 'quantity' => mt_rand(1, 2)];
        }

        // About one sale in four is paid from a member's savings.
        $customer = mt_rand(1, 4) === 1 ? $this->members[array_rand($this->members)]->fresh() : null;

        try {
            CheckoutSale::handle($drawer->fresh(), array_values($cart), $customer ? 'wallet' : 'cash', $customer, 0, $cashier);
        } catch (PosTransactionException|\Bavix\Wallet\Exceptions\InsufficientFunds|\Bavix\Wallet\Exceptions\BalanceIsEmpty) {
            // Sold out or not enough savings: a real cashier would just change the order.
            try {
                CheckoutSale::handle($drawer->fresh(), [reset($cart)], 'cash', null, 0, $cashier);
            } catch (PosTransactionException) {
            }
        }
    }

    private function afterSales(): void
    {
        // A sale entered by mistake, cancelled by the admin.
        $this->at(-3, '11:05', function () {
            $sale = SalesTransaction::whereDate('transaction_date', today())->where('payment_method', 'cash')->orderBy('transaction_id')->first();
            if ($sale) {
                VoidSale::handle($sale->transaction_id, $this->admin);
            }
        });

        // Stock count at Lantai 1: two broken bottles, one pack missing.
        $this->at(-2, '16:00', function () {
            $lines = [];
            foreach (['Teh Botol Sosro 450ml' => [-2, 'rusak', 'Botol pecah saat dipindahkan'], 'Beng-Beng' => [-1, 'hilang', null], 'Aqua 600ml' => [0, null, null]] as $name => [$diff, $reason, $note]) {
                $product = $this->products[$name];
                $current = (int) Stock::where('product_id', $product->product_id)->where('location_id', $this->lantai1->location_id)->value('current_stock');
                $lines[$product->product_id] = ['counted' => max(0, $current + $diff), 'reason' => $reason, 'note' => $note];
            }
            StockOpname::record($this->lantai1->location_id, $lines, $this->admin, 'Hitung stok mingguan');
        });

        // Cash-outs: one paid, one refused, two waiting.
        $this->at(-12, '10:00', fn () => $this->cashOut($this->members[0], 200_000, 'Keperluan keluarga', 'approved'), $this->members[0]);
        $this->at(-8, '10:00', fn () => $this->cashOut($this->members[8], 2_000_000, 'Tarik tabungan', 'rejected'), $this->members[8]);
        $this->at(-1, '09:40', fn () => $this->cashOut($this->members[5], 100_000, 'Uang saku anak', 'pending'), $this->members[5]);
        $this->at(0, '08:10', fn () => $this->cashOut($this->demoMember, 50_000, 'Beli pulsa', 'pending'), $this->demoMember);
    }

    private function cashOut(User $member, int $amount, string $notes, string $outcome): void
    {
        $request = CashOutTransaction::create(['user_id' => $member->user_id, 'amount' => $amount, 'transaction_date' => today(), 'notes' => $notes, 'status' => 'pending']);
        if ($outcome === 'pending') {
            return;
        }

        Auth::setUser($this->admin);
        if ($outcome === 'approved') {
            $member->fresh()->getWallet('simpanan')->withdraw($amount, ['description' => 'Penarikan tunai disetujui: ' . $notes, 'reference_id' => $request->cash_out_id]);
            $request->update(['status' => 'approved', 'processed_by' => $this->admin->user_id]);
            Audit::log('pencairan.disetujui', 'Menyetujui pencairan Rp ' . number_format($amount, 0, ',', '.') . ' untuk ' . $member->full_name, $request);
        } else {
            $request->update(['status' => 'rejected', 'processed_by' => $this->admin->user_id, 'notes' => $notes . ' (saldo tidak mencukupi)']);
            Audit::log('pencairan.ditolak', 'Menolak pencairan Rp ' . number_format($amount, 0, ',', '.') . ' untuk ' . $member->full_name, $request);
        }
    }
}
