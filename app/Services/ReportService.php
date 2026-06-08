<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class ReportService
{
    /**
     * Get sales summary for a specific period and outlet.
     */
    public function getSalesSummary($outletId, $startDate, $endDate)
    {
        return Transaction::where('outlet_id', $outletId)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->select(
                DB::raw('COUNT(id) as total_transactions'),
                DB::raw('SUM(subtotal) as total_subtotal'),
                DB::raw('SUM(tax) as total_tax'),
                DB::raw('SUM(discount_amount) as total_discount'),
                DB::raw('SUM(service_charge) as total_service_charge'),
                DB::raw('SUM(total) as total_revenue')
            )
            ->first();
    }

    /**
     * Get Gross Profit report.
     * Profit = Selling Price - Cost Price (HPP)
     */
    public function getGrossProfit($outletId, $startDate, $endDate)
    {
        return TransactionItem::whereHas('transaction', function ($query) use ($outletId, $startDate, $endDate) {
            $query->where('outlet_id', $outletId)
                ->whereBetween('created_at', [$startDate, $endDate]);
        })
            ->select(
                DB::raw('SUM(subtotal) as total_sales'),
                DB::raw('SUM(quantity * cost_price) as total_cost'),
                DB::raw('SUM(subtotal - (quantity * cost_price)) as gross_profit')
            )
            ->first();
    }

    /**
     * Get Top Selling Items.
     */
    public function getTopSellingItems($outletId, $limit = 10)
    {
        return TransactionItem::whereHas('transaction', function ($query) use ($outletId) {
            $query->where('outlet_id', $outletId);
        })
            ->select(
                'product_id',
                DB::raw('SUM(quantity) as total_qty'),
                DB::raw('SUM(subtotal) as total_amount')
            )
            ->with('product:id,name')
            ->groupBy('product_id')
            ->orderBy('total_qty', 'desc')
            ->limit($limit)
            ->get();
    }

    /**
     * Get Daily Sales for the current month (for Chart).
     */
    public function getDailySalesChart($outletId)
    {
        $startOfMonth = Carbon::now()->startOfMonth();
        $endOfMonth = Carbon::now()->endOfMonth();

        return Transaction::where('outlet_id', $outletId)
            ->whereBetween('created_at', [$startOfMonth, $endOfMonth])
            ->select(
                DB::raw('DATE(created_at) as date'),
                DB::raw('SUM(total) as daily_total')
            )
            ->groupBy('date')
            ->orderBy('date', 'asc')
            ->get();
    }
}
