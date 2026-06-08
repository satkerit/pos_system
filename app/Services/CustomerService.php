<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Transaction;

class CustomerService
{
    /**
     * Get or create a customer by phone number.
     */
    public function findOrCreateCustomer(array $data)
    {
        return Customer::firstOrCreate(
            ['phone' => $data['phone']],
            [
                'name' => $data['name'],
                'email' => $data['email'] ?? null,
            ]
        );
    }

    /**
     * Get customer purchase history and loyalty points.
     */
    public function getCustomerDetails($customerId)
    {
        $customer = Customer::with(['transactions' => function ($query) {
            $query->latest()->limit(10);
        }])->findOrFail($customerId);

        return [
            'customer' => $customer,
            'total_spent' => Transaction::where('customer_id', $customerId)->sum('total'),
            'transaction_count' => Transaction::where('customer_id', $customerId)->count(),
        ];
    }

    /**
     * Redeem loyalty points for a discount.
     */
    public function redeemPoints($customerId, $pointsToRedeem)
    {
        $customer = Customer::findOrFail($customerId);

        if ($customer->loyalty_points < $pointsToRedeem) {
            throw new \Exception("Poin loyalitas tidak mencukupi.");
        }

        // Logic for point conversion (e.g., 1 point = Rp 100 discount)
        $discountAmount = $pointsToRedeem * 100;

        $customer->decrement('loyalty_points', $pointsToRedeem);

        return $discountAmount;
    }
}
