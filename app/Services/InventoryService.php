<?php

namespace App\Services;

use App\Models\OutletProduct;
use App\Models\InventoryLog;
use Illuminate\Support\Facades\DB;
use Exception;

class InventoryService
{
    /**
     * Adjust stock for a specific outlet and product.
     */
    public function adjustStock(array $data)
    {
        return DB::transaction(function () use ($data) {
            $outletProduct = OutletProduct::where('outlet_id', $data['outlet_id'])
                ->where('product_id', $data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $oldStock = $outletProduct->stock;
            $newStock = $oldStock + $data['quantity'];

            if ($newStock < 0) {
                throw new Exception("Stok tidak boleh negatif.");
            }

            // Update Stock
            $outletProduct->update(['stock' => $newStock]);

            // Create Log
            InventoryLog::create([
                'outlet_id'  => $data['outlet_id'],
                'product_id' => $data['product_id'],
                'user_id'    => auth()->id(),
                'quantity'   => $data['quantity'],
                'type'       => $data['type'], // stock_in, stock_out, adjustment
                'note'       => $data['note'] ?? null,
            ]);

            return $outletProduct;
        });
    }

    /**
     * Stock Opname (Directly set the stock level).
     */
    public function stockOpname(array $data)
    {
        return DB::transaction(function () use ($data) {
            $outletProduct = OutletProduct::where('outlet_id', $data['outlet_id'])
                ->where('product_id', $data['product_id'])
                ->lockForUpdate()
                ->firstOrFail();

            $difference = $data['new_stock'] - $outletProduct->stock;

            // Update Stock
            $outletProduct->update(['stock' => $data['new_stock']]);

            // Create Log
            InventoryLog::create([
                'outlet_id'  => $data['outlet_id'],
                'product_id' => $data['product_id'],
                'user_id'    => auth()->id(),
                'quantity'   => $difference,
                'type'       => 'adjustment',
                'note'       => "Stock Opname: " . ($data['note'] ?? 'No note'),
            ]);

            return $outletProduct;
        });
    }

    /**
     * Get low stock products for an outlet.
     */
    public function getLowStockAlerts($outletId)
    {
        return OutletProduct::where('outlet_id', $outletId)
            ->whereRaw('stock <= low_stock_threshold')
            ->with('product')
            ->get();
    }
}
