<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Services\AdminReportExcelExporter;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CustomerController extends Controller
{
    /** @var array<string, string> */
    private const SORTS = [
        'newest' => 'Terbaru',
        'spending_desc' => 'Total Belanja Tertinggi',
        'spending_asc' => 'Total Belanja Terendah',
        'transactions_desc' => 'Transaksi Terbanyak',
        'transactions_asc' => 'Transaksi Tersedikit',
    ];

    /** @var array<string, string> */
    private const PAID_FILTERS = [
        'all' => 'Semua Pelanggan',
        'with_paid' => 'Pernah Transaksi Lunas',
        'without_paid' => 'Belum Pernah Transaksi Lunas',
    ];

    public function index(Request $request): View
    {
        $filters = $this->resolveFilters($request);

        $customers = $this->filteredCustomersQuery($filters)
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', [
            'customers' => $customers,
            'search' => $filters['search'],
            'joinedFrom' => $filters['joined_from'],
            'joinedTo' => $filters['joined_to'],
            'paidFilter' => $filters['paid_filter'],
            'paidFilters' => self::PAID_FILTERS,
            'sort' => $filters['sort'],
            'sorts' => self::SORTS,
            'summary' => $this->buildSummary($filters),
            'exportParams' => array_filter([
                'q' => $filters['search'] !== '' ? $filters['search'] : null,
                'joined_from' => $filters['joined_from'],
                'joined_to' => $filters['joined_to'],
                'paid_filter' => $filters['paid_filter'] !== 'all' ? $filters['paid_filter'] : null,
                'sort' => $filters['sort'] !== 'newest' ? $filters['sort'] : null,
            ], fn ($value) => $value !== null),
        ]);
    }

    /** Export XLSX seluruh pelanggan hasil filter aktif (tanpa pagination). */
    public function export(Request $request, AdminReportExcelExporter $excel): StreamedResponse
    {
        $filters = $this->resolveFilters($request);

        $customers = $this->filteredCustomersQuery($filters)->get();

        return $this->xlsxResponse(
            $excel->customersSpreadsheet($customers),
            'pelanggan-'.now()->format('Ymd-His').'.xlsx',
        );
    }

    public function show(User $user): View
    {
        abort_unless($user->isCustomer(), 404);

        $addresses = $user->addresses()
            ->orderByDesc('is_primary')
            ->orderBy('id')
            ->get();

        $paidOrders = $user->orders()->revenueEligible();

        $lastTransactionAt = $user->orders()->max('created_at');

        $summary = [
            'ordersCount' => $user->orders()->count(),
            'paidOrdersCount' => (clone $paidOrders)->count(),
            'paidTotalSpending' => (float) ((clone $paidOrders)->sum('total_amount') ?? 0),
            // Terakhir berdasarkan created_at semua pesanan (bukan hanya yang lunas) — dilabeli eksplisit di tampilan.
            'lastTransactionAt' => $lastTransactionAt ? Carbon::parse($lastTransactionAt) : null,
        ];

        $orders = $user->orders()
            ->with(['paymentMethod', 'shippingMethod'])
            ->withSum('items as items_quantity', 'quantity')
            ->latest()
            ->paginate(10);

        return view('admin.customers.show', [
            'customer' => $user,
            'addresses' => $addresses,
            'orders' => $orders,
            'summary' => $summary,
        ]);
    }

    /**
     * Validasi & normalisasi parameter daftar/export — sumber tunggal agar
     * halaman daftar dan ekspor selalu memakai filter yang identik.
     *
     * @return array{search: string, joined_from: ?string, joined_to: ?string, paid_filter: string, sort: string}
     */
    private function resolveFilters(Request $request): array
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:255'],
            'joined_from' => ['nullable', 'date'],
            'joined_to' => ['nullable', 'date'],
            'paid_filter' => ['nullable', 'string', Rule::in(array_keys(self::PAID_FILTERS))],
            'sort' => ['nullable', 'string', Rule::in(array_keys(self::SORTS))],
        ]);

        $joinedFrom = $validated['joined_from'] ?? null;
        $joinedTo = $validated['joined_to'] ?? null;

        if ($joinedFrom && $joinedTo && Carbon::parse($joinedFrom)->gt(Carbon::parse($joinedTo))) {
            [$joinedFrom, $joinedTo] = [$joinedTo, $joinedFrom];
        }

        return [
            'search' => trim((string) ($validated['q'] ?? '')),
            'joined_from' => $joinedFrom,
            'joined_to' => $joinedTo,
            'paid_filter' => $validated['paid_filter'] ?? 'all',
            'sort' => $validated['sort'] ?? 'newest',
        ];
    }

    /**
     * Builder pelanggan terfilter lengkap dengan agregat transaksi dan pengurutan.
     * Dipakai bersama oleh pagination daftar dan ekspor (tanpa pagination).
     *
     * @param  array{search: string, joined_from: ?string, joined_to: ?string, paid_filter: string, sort: string}  $filters
     */
    private function filteredCustomersQuery(array $filters): Builder
    {
        $query = User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $query->where(function (Builder $query) use ($filters) {
                    $query->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('email', 'like', "%{$filters['search']}%")
                        ->orWhere('phone', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['joined_from'], fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['joined_from']))
            ->when($filters['joined_to'], fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['joined_to']))
            ->when($filters['paid_filter'] === 'with_paid', fn (Builder $query) => $query->whereHas('orders', fn (Builder $orders) => $orders->revenueEligible()))
            ->when($filters['paid_filter'] === 'without_paid', fn (Builder $query) => $query->whereDoesntHave('orders', fn (Builder $orders) => $orders->revenueEligible()))
            ->with('primaryAddress')
            ->withCount([
                'orders as orders_count',
                'orders as paid_orders_count' => fn (Builder $query) => $query->revenueEligible(),
            ])
            ->withSum([
                'orders as paid_total_spending' => fn (Builder $query) => $query->revenueEligible(),
            ], 'total_amount')
            ->withMax('orders as last_transaction_at', 'created_at');

        return $this->applySort($query, $filters['sort']);
    }

    private function applySort(Builder $query, string $sort): Builder
    {
        return match ($sort) {
            'spending_desc' => $query->orderByRaw('COALESCE(paid_total_spending, 0) DESC')->orderByDesc('created_at')->orderByDesc('id'),
            'spending_asc' => $query->orderByRaw('COALESCE(paid_total_spending, 0) ASC')->orderByDesc('created_at')->orderByDesc('id'),
            'transactions_desc' => $query->orderByRaw('COALESCE(paid_orders_count, 0) DESC')->orderByDesc('created_at')->orderByDesc('id'),
            'transactions_asc' => $query->orderByRaw('COALESCE(paid_orders_count, 0) ASC')->orderByDesc('created_at')->orderByDesc('id'),
            default => $query->latest()->orderByDesc('id'),
        };
    }

    /**
     * Ringkasan atas populasi hasil filter yang sama (tanpa pagination).
     * Total belanja dijumlahkan dari pesanan lunas milik pelanggan terfilter,
     * sejalan dengan definisi pendapatan AdminReportService.
     *
     * @param  array{search: string, joined_from: ?string, joined_to: ?string, paid_filter: string, sort: string}  $filters
     * @return array{total: int, withPaid: int, withoutPaid: int, paidRevenue: float}
     */
    private function buildSummary(array $filters): array
    {
        $base = $this->baseFilteredQuery($filters);

        $total = (clone $base)->count();
        $withPaid = (clone $base)
            ->whereHas('orders', fn (Builder $orders) => $orders->revenueEligible())
            ->count();

        $paidRevenue = (float) (Order::query()
            ->revenueEligible()
            ->whereIn('user_id', (clone $base)->select('id'))
            ->sum('total_amount') ?? 0);

        return [
            'total' => $total,
            'withPaid' => $withPaid,
            'withoutPaid' => $total - $withPaid,
            'paidRevenue' => $paidRevenue,
        ];
    }

    /**
     * Query pelanggan terfilter tanpa agregat/pengurutan (untuk hitung ringkasan).
     *
     * @param  array{search: string, joined_from: ?string, joined_to: ?string, paid_filter: string, sort: string}  $filters
     */
    private function baseFilteredQuery(array $filters): Builder
    {
        return User::query()
            ->where('role', User::ROLE_CUSTOMER)
            ->when($filters['search'] !== '', function (Builder $query) use ($filters) {
                $query->where(function (Builder $query) use ($filters) {
                    $query->where('name', 'like', "%{$filters['search']}%")
                        ->orWhere('email', 'like', "%{$filters['search']}%")
                        ->orWhere('phone', 'like', "%{$filters['search']}%");
                });
            })
            ->when($filters['joined_from'], fn (Builder $query) => $query->whereDate('created_at', '>=', $filters['joined_from']))
            ->when($filters['joined_to'], fn (Builder $query) => $query->whereDate('created_at', '<=', $filters['joined_to']))
            ->when($filters['paid_filter'] === 'with_paid', fn (Builder $query) => $query->whereHas('orders', fn (Builder $orders) => $orders->revenueEligible()))
            ->when($filters['paid_filter'] === 'without_paid', fn (Builder $query) => $query->whereDoesntHave('orders', fn (Builder $orders) => $orders->revenueEligible()));
    }

    private function xlsxResponse(Spreadsheet $spreadsheet, string $filename): StreamedResponse
    {
        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                (new XlsxWriter($spreadsheet))->save('php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
