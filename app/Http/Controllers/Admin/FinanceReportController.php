<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\User;
use App\Models\VoucherRequest;
use Illuminate\Http\Request;

class FinanceReportController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        if ($user->isCashier()) {
            // Kasir melihat Pemasukan (pesanan lunas di node-nya) vs Pengeluaran (kulakan voucher yang disetujui)
            $incomeOrders = Order::where('node_code', $user->node_code)
                ->where('status', Order::PAID)
                ->latest('paid_at')
                ->get();

            $expenseRequests = VoucherRequest::where('user_id', $user->id)
                ->where('status', VoucherRequest::STATUS_APPROVED)
                ->latest('approved_at')
                ->get();

            $totalIncome  = (int) $incomeOrders->sum('price');
            $totalExpense = (int) $expenseRequests->sum('total_paid');
            $netProfit    = $totalIncome - $totalExpense;
            $stocks       = $user->stocks()->with('package')->get();

            return view('admin.finance-cashier', compact(
                'incomeOrders',
                'expenseRequests',
                'totalIncome',
                'totalExpense',
                'netProfit',
                'stocks'
            ));
        }

        // Admin Pengelola wids-shop melihat rekap seluruh mitra kasir & pendapatan grosir
        $cashiers = User::where('role', User::ROLE_CASHIER)
            ->with(['stocks.package'])
            ->get()
            ->map(function (User $c) {
                $c->retail_sales = (int) Order::where('node_code', $c->node_code)
                    ->where('status', Order::PAID)
                    ->sum('price');
                $c->wholesale_paid = (int) VoucherRequest::where('user_id', $c->id)
                    ->where('status', VoucherRequest::STATUS_APPROVED)
                    ->sum('total_paid');
                return $c;
            });

        $totalWholesaleIncome = (int) VoucherRequest::where('status', VoucherRequest::STATUS_APPROVED)->sum('total_paid');
        $totalRetailTurnover  = (int) Order::where('status', Order::PAID)->sum('price');

        return view('admin.finance-admin', compact(
            'cashiers',
            'totalWholesaleIncome',
            'totalRetailTurnover'
        ));
    }
}
