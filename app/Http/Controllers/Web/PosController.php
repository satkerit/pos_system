<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Category;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index()
    {
        $categories = Category::all();
        // In real scenario, we would filter by outlet_id via global scope
        $products = Product::with(['category', 'variants'])->where('is_active', true)->get();

        return view('pos.index', compact('categories', 'products'));
    }
}
