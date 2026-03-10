<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'client' => ['required', 'array'],
            'client.name' => ['required', 'string', 'max:255'],
            'client.email' => ['required', 'email', 'max:255'],
            'card' => ['required', 'array'],
            'card.number' => ['required', 'string', 'digits:16'],
            'card.cvv' => ['required', 'string', 'min:3', 'max:4'],
            'products' => ['required', 'array', 'min:1'],
            'products.*.id' => ['required', 'integer', 'exists:products,id'],
            'products.*.quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'client.name.required' => 'Client name is required.',
            'client.email.required' => 'Client email is required.',
            'client.email.email' => 'Client email must be a valid email address.',
            'card.number.required' => 'Card number is required.',
            'card.number.digits' => 'Card number must be exactly 16 digits.',
            'card.cvv.required' => 'Card CVV is required.',
            'products.required' => 'At least one product is required.',
            'products.*.id.exists' => 'One or more products do not exist.',
            'products.*.quantity.min' => 'Product quantity must be at least 1.',
        ];
    }
}
