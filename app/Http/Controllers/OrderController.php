<?php

namespace App\Http\Controllers;
use App\Models\CartItem;
use App\Models\Order;
use App\Models\OrderItem;               
use Illuminate\Http\Request;

class OrderController extends Controller
{
   public function checkout()
{
    $cart = CartItem::with('product')
        ->where('user_id', auth()->id())
        ->get();

    if ($cart->isEmpty()) {
        return response()->json(['message' => 'Cart is empty'], 400);
    }

    $total = 0;

    foreach ($cart as $item) {
        if ($item->product->stock < $item->quantity) {
            return response()->json([
                'message' => "Not enough stock for {$item->product->name}"
            ], 400);
        }
        $total += $item->product->price * $item->quantity;
    }

    $order = Order::create([
        'user_id' => auth()->id(),
        'total_amount' => $total
    ]);

    foreach ($cart as $item) {
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $item->product_id,
            'quantity' => $item->quantity,
            'price' => $item->product->price
        ]);

        // reduce stock
        $item->product->decrement('stock', $item->quantity);
    }

    CartItem::where('user_id', auth()->id())->delete();

    return response()->json([
        'message' => 'Order placed successfully',
        'order' => $order
    ]);
}
public function userOrders()
{
    return Order::with('items.product')
        ->where('user_id', auth()->id())
        ->get();
}
public function adminOrders()
{
    return Order::with('items.product', 'user')->get();
}


}
