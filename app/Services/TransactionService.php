<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\TransactionItem;
use App\Models\OutletProduct;
use App\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Exception;

class TransactionService
{
    /**
     * Process checkout transaction.
     * Menggunakan Database Transaction untuk memastikan atomisitas data.
     */
    public function processCheckout(array $data)
    {
        return DB::transaction(function () use ($data) {
            // 1. Generate Invoice Number
            $invoiceNumber = $this->generateInvoiceNumber($data['outlet_id']);

            // 2. Create Transaction Header
            $transaction = Transaction::create([
                'outlet_id'       => $data['outlet_id'],
                'user_id'         => auth()->id(),
                'customer_id'     => $data['customer_id'] ?? null,
                'shift_id'        => $data['shift_id'] ?? null,
                'invoice_number'  => $invoiceNumber,
                'subtotal'        => $data['subtotal'],
                'tax'             => $data['tax'] ?? 0,
                'discount_amount' => $data['discount_amount'] ?? 0,
                'service_charge'  => $data['service_charge'] ?? 0,
                'total'           => $data['total'],
                'status'          => 'paid',
            ]);

            // 3. Process Items & Update Stock
            foreach ($data['items'] as $item) {
                // Lock the stock record for update to prevent race conditions
                $outletProduct = OutletProduct::where('outlet_id', $data['outlet_id'])
                    ->where('product_id', $item['product_id'])
                    ->lockForUpdate()
                    ->firstOrFail();

                // Validate stock sufficiency
                if ($outletProduct->stock < $item['quantity']) {
                    throw new Exception("Stok produk {$item['product_name']} tidak mencukupi.");
                }

                // Create Transaction Item
                TransactionItem::create([
                    'transaction_id' => $transaction->id,
                    'product_id'     => $item['product_id'],
                    'variant_id'     => $item['variant_id'] ?? null,
                    'quantity'       => $item['quantity'],
                    'price'          => $item['price'],
                    'cost_price'     => $outletProduct->cost_price, // Track HPP at transaction time
                    'subtotal'       => $item['subtotal'],
                ]);

                // Reduce Stock
                $outletProduct->decrement('stock', $item['quantity']);
            }

            // 4. Record Payment
            Payment::create([
                'transaction_id' => $transaction->id,
                'payment_method' => $data['payment_method'],
                'amount'         => $data['payment_amount'],
                'reference_number' => $data['payment_reference'] ?? null,
            ]);

            // 5. Update Customer Points (if applicable)
            if ($transaction->customer_id) {
                $this->updateCustomerLoyaltyPoints($transaction);
            }

            return $transaction->load(['items', 'payments']);
        });
    }

    private function generateInvoiceNumber($outletId)
    {
        $prefix = "INV-" . str_pad($outletId, 3, '0', STR_PAD_LEFT) . "-" . date('Ymd');
        $lastTransaction = Transaction::where('invoice_number', 'like', "$prefix%")
            ->latest()
            ->first();

        $sequence = 1;
        if ($lastTransaction) {
            $lastSequence = (int) substr($lastTransaction->invoice_number, -4);
            $sequence = $lastSequence + 1;
        }

        return $prefix . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    private function updateCustomerLoyaltyPoints(Transaction $transaction)
    {
        // Simple logic: 1 point for every 10,000 spent
        $points = floor($transaction->total / 10000);
        $transaction->customer->increment('loyalty_points', $points);
    }
}
