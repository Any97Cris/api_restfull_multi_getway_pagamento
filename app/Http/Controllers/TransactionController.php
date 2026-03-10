<?php

namespace App\Http\Controllers;

use App\DTOs\PaymentData;
use App\Http\Requests\PurchaseRequest;
use App\Models\Client;
use App\Models\Product;
use App\Models\Transaction;
use App\Services\GatewayManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class TransactionController extends Controller
{
    public function __construct(private GatewayManager $gatewayManager) {}

    public function index(): JsonResponse
    {
        $transactions = Transaction::with(['client:id,name,email', 'gateway:id,name', 'products:id,name,amount'])
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn ($t) => $this->formatTransaction($t));

        return response()->json($transactions);
    }

    public function show(Transaction $transaction): JsonResponse
    {
        $transaction->load(['client:id,name,email', 'gateway:id,name', 'products:id,name,amount']);

        return response()->json($this->formatTransaction($transaction));
    }

    public function purchase(PurchaseRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $productIds = collect($validated['products'])->pluck('id');
        $products = Product::whereIn('id', $productIds)->get()->keyBy('id');

        $totalAmount = 0;
        foreach ($validated['products'] as $item) {
            $product = $products->get($item['id']);
            $totalAmount += $product->amount * $item['quantity'];
        }

        $paymentData = new PaymentData(
            amount: $totalAmount,
            name: $validated['client']['name'],
            email: $validated['client']['email'],
            cardNumber: $validated['card']['number'],
            cvv: $validated['card']['cvv'],
        );

        $chargeResult = $this->gatewayManager->charge($paymentData);

        if (!$chargeResult['success']) {
            return response()->json([
                'message' => 'Payment failed. Please try again.',
                'error' => $chargeResult['result']->errorMessage,
            ], 422);
        }

        $transaction = DB::transaction(function () use ($validated, $products, $totalAmount, $paymentData, $chargeResult) {
            $client = Client::firstOrCreate(
                ['email' => $validated['client']['email']],
                ['name' => $validated['client']['name']]
            );

            $transaction = Transaction::create([
                'client_id' => $client->id,
                'gateway_id' => $chargeResult['gateway']->id,
                'external_id' => $chargeResult['result']->externalId,
                'status' => 'paid',
                'amount' => $totalAmount,
                'card_last_numbers' => $paymentData->getCardLastNumbers(),
            ]);

            foreach ($validated['products'] as $item) {
                $product = $products->get($item['id']);
                $transaction->transactionProducts()->create([
                    'product_id' => $product->id,
                    'quantity' => $item['quantity'],
                    'unit_amount' => $product->amount,
                ]);
            }

            return $transaction;
        });

        $transaction->load(['client:id,name,email', 'gateway:id,name', 'products:id,name,amount']);

        return response()->json([
            'message' => 'Purchase completed successfully.',
            'transaction' => $this->formatTransaction($transaction),
        ], 201);
    }

    public function refund(Transaction $transaction): JsonResponse
    {
        if (!$transaction->isPaid()) {
            return response()->json([
                'message' => 'Transaction cannot be refunded. Current status: ' . $transaction->status,
            ], 422);
        }

        $success = $this->gatewayManager->refund($transaction->gateway, $transaction->external_id);

        if (!$success) {
            return response()->json(['message' => 'Refund failed. Please try again.'], 422);
        }

        $transaction->update(['status' => 'refunded']);

        $transaction->load(['client:id,name,email', 'gateway:id,name', 'products:id,name,amount']);

        return response()->json([
            'message' => 'Refund processed successfully.',
            'transaction' => $this->formatTransaction($transaction),
        ]);
    }

    private function formatTransaction(Transaction $transaction): array
    {
        return [
            'id' => $transaction->id,
            'client' => $transaction->client ? [
                'id' => $transaction->client->id,
                'name' => $transaction->client->name,
                'email' => $transaction->client->email,
            ] : null,
            'gateway' => $transaction->gateway?->name,
            'external_id' => $transaction->external_id,
            'status' => $transaction->status,
            'amount' => $transaction->amount,
            'card_last_numbers' => $transaction->card_last_numbers,
            'created_at' => $transaction->created_at,
            'products' => $transaction->products->map(fn ($p) => [
                'id' => $p->id,
                'name' => $p->name,
                'quantity' => $p->pivot->quantity,
                'unit_amount' => $p->pivot->unit_amount,
                'subtotal' => $p->pivot->quantity * $p->pivot->unit_amount,
            ]),
        ];
    }
}
