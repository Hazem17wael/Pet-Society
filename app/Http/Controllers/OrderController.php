<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\OrderContent;
use App\Http\Requests\OrderCheckoutRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function store(OrderCheckoutRequest $request)
    {
        $validated = $request->validated();

        $isSqlite = DB::getDriverName() === 'sqlite';

        $orderAttributes = [
            // Legacy columns are NOT NULL in your migration.
            'UserID' => $validated['UserID'],
            'TotalPrice' => $validated['TotalPrice'],
        ];

        // On sqlite, `UserID` and `user_id` collide (case-insensitive identifiers),
        // so only write the legacy columns.
        if (!$isSqlite) {
            $orderAttributes['user_id'] = $validated['UserID'];
            $orderAttributes['total_price'] = $validated['TotalPrice'];
        }

        $order = Order::create($orderAttributes);

        foreach ($validated['products'] as $product) {
            OrderContent::create([
                'order_id' => $order->id,
                'product_id' => $product['product_id'],
                'quantity' => $product['quantity'],
            ]);
        }

        return response()->json($order->load('orderContents.product'), 201);
    }

    public function getUserOrderHistory($userId)
    {
        $orders = Order::with('orderContents.product')
            ->where('user_id', $userId)
            ->get();

        if ($orders->isEmpty()) {
            return response()->json(['message' => 'No orders found for this user'], 404);
        }

        return response()->json($orders, 200);
    }
}
