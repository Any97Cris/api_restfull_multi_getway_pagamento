<?php

namespace App\Http\Controllers;

use App\Models\Client;
use Illuminate\Http\JsonResponse;

class ClientController extends Controller
{
    public function index(): JsonResponse
    {
        $clients = Client::select('id', 'name', 'email', 'created_at')->get();

        return response()->json($clients);
    }

    public function show(Client $client): JsonResponse
    {
        $client->load([
            'transactions' => function ($query) {
                $query->with(['gateway:id,name', 'products:id,name,amount'])
                    ->orderBy('created_at', 'desc');
            },
        ]);

        return response()->json([
            'id' => $client->id,
            'name' => $client->name,
            'email' => $client->email,
            'created_at' => $client->created_at,
            'transactions' => $client->transactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'gateway' => $transaction->gateway->name,
                    'external_id' => $transaction->external_id,
                    'status' => $transaction->status,
                    'amount' => $transaction->amount,
                    'card_last_numbers' => $transaction->card_last_numbers,
                    'created_at' => $transaction->created_at,
                    'products' => $transaction->products->map(function ($product) {
                        return [
                            'id' => $product->id,
                            'name' => $product->name,
                            'quantity' => $product->pivot->quantity,
                            'unit_amount' => $product->pivot->unit_amount,
                            'subtotal' => $product->pivot->quantity * $product->pivot->unit_amount,
                        ];
                    }),
                ];
            }),
        ]);
    }
}
