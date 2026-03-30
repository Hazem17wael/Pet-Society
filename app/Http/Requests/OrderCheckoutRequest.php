<?php

namespace App\Http\Requests;

use App\Models\Pets;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;

class OrderCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Prevent creating orders for other users.
        return Auth::check() && (int) $this->input('UserID') === Auth::id();
    }

    public function rules(): array
    {
        return [
            'UserID' => 'required|integer|exists:users,id',
            'status' => 'required|string',
            'TotalPrice' => 'required|numeric',
            'products' => 'required|array',
            'products.*.product_id' => 'required|exists:products,id',
            'products.*.quantity' => 'required|integer|min:1',
        ];
    }
}

