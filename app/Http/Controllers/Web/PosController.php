<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use App\Models\OutletProduct;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        
        // Determine which outlet to show
        // If owner and no active_outlet_id in session, we might want to pick the first one or show a selector
        $outletId = session('active_outlet_id') ?? $user->outlet_id;

        if (!$outletId && $user->hasRole('Owner')) {
            // Fallback for owner: pick the first outlet
            $outletId = \App\Models\Outlet::first()->id;
            session(['active_outlet_id' => $outletId]);
        }

        $categories = Category::all();
        
        // Fetch products specifically for this outlet with their prices and stock
        $products = OutletProduct::where('outlet_id', $outletId)
            ->with(['product.category', 'product.variants'])
            ->get()
            ->map(function ($op) {
                return [
                    'id' => $op->product_id,
                    'name' => $op->product->name,
                    'category_id' => $op->product->category_id,
                    'category_name' => $op->product->category->name,
                    'price' => (float) $op->selling_price,
                    'stock' => $op->stock,
                    'image' => $op->product->image,
                    'barcode' => $op->product->barcode,
                ];
            });
        
        return view('pos.index', compact('categories', 'products'));
    }
}
