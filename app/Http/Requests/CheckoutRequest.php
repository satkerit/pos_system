<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'outlet_id'       => 'required|exists:outlets,id',
            'customer_id'     => 'nullable|exists:customers,id',
            'shift_id'        => 'nullable|exists:shifts,id',
            'items'           => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.variant_id' => 'nullable|exists:product_variants,id',
            'items.*.quantity'   => 'required|integer|min:1',
            'items.*.price'      => 'required|numeric|min:0',
            'items.*.subtotal'   => 'required|numeric|min:0',
            'subtotal'        => 'required|numeric|min:0',
            'tax'             => 'nullable|numeric|min:0',
            'discount_amount' => 'nullable|numeric|min:0',
            'service_charge'  => 'nullable|numeric|min:0',
            'total'           => 'required|numeric|min:0',
            'payment_method'  => 'required|string|in:cash,debit,credit,qris',
            'payment_amount'  => 'required|numeric|min:0',
            'payment_reference' => 'nullable|string|max:100',
        ];
    }
}
