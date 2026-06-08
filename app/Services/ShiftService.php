<?php

namespace App\Services;

use App\Models\Shift;
use Carbon\Carbon;
use Exception;
use Illuminate\Support\Facades\DB;

class ShiftService
{
    /**
     * Open a new shift for a cashier at an outlet.
     */
    public function openShift(array $data)
    {
        // Check if there's already an active shift for this user at this outlet
        $activeShift = Shift::where('user_id', auth()->id())
            ->where('outlet_id', $data['outlet_id'])
            ->whereNull('ended_at')
            ->first();

        if ($activeShift) {
            throw new Exception("Anda masih memiliki shift yang aktif. Silakan tutup shift sebelumnya terlebih dahulu.");
        }

        return Shift::create([
            'outlet_id'     => $data['outlet_id'],
            'user_id'       => auth()->id(),
            'start_balance' => $data['start_balance'],
            'started_at'    => Carbon::now(),
        ]);
    }

    /**
     * Close an active shift.
     */
    public function closeShift($shiftId, array $data)
    {
        $shift = Shift::findOrFail($shiftId);

        if ($shift->ended_at) {
            throw new Exception("Shift ini sudah ditutup.");
        }

        // Calculate expected ending balance based on cash transactions during the shift
        // This is a simplified version; in reality, you'd sum up all cash payments.
        $totalCashTransactions = DB::table('payments')
            ->join('transactions', 'payments.transaction_id', '=', 'transactions.id')
            ->where('transactions.shift_id', $shift->id)
            ->where('payments.payment_method', 'cash')
            ->sum('payments.amount');

        $expectedBalance = $shift->start_balance + $totalCashTransactions;

        $shift->update([
            'end_balance' => $data['end_balance'],
            'ended_at'    => Carbon::now(),
        ]);

        return [
            'shift' => $shift,
            'expected_balance' => $expectedBalance,
            'actual_balance' => $data['end_balance'],
            'difference' => $data['end_balance'] - $expectedBalance,
        ];
    }

    /**
     * Get active shift for current user.
     */
    public function getActiveShift($outletId)
    {
        return Shift::where('user_id', auth()->id())
            ->where('outlet_id', $outletId)
            ->whereNull('ended_at')
            ->first();
    }
}
