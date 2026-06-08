<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\CheckoutRequest;
use App\Services\TransactionService;
use Illuminate\Http\JsonResponse;
use Exception;

class CheckoutController extends Controller
{
    protected $transactionService;

    public function __construct(TransactionService $transactionService)
    {
        $this->transactionService = $transactionService;
    }

    /**
     * Store a newly created transaction in storage.
     */
    public function store(CheckoutRequest $request): JsonResponse
    {
        try {
            $transaction = $this->transactionService->processCheckout($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Transaksi berhasil diproses.',
                'data'    => $transaction
            ], 201);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan saat memproses transaksi.',
                'error'   => $e->getMessage()
            ], 422);
        }
    }
}
