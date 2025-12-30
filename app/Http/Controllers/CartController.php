<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\CartItem;

class CartController extends Controller
{
  public function add(Request $request)
{
    $request->validate([
        'product_id' => 'required|exists:products,id',
        'quantity' => 'required|integer|min:1',
    ]);

    $item = CartItem::updateOrCreate([
        'user_id' => auth()->id(),
        'product_id' => $request->product_id
    ], [
        'quantity' => \DB::raw('quantity + ' . $request->quantity)
    ]);

    return response()->json([
        'message' => 'Added to cart',
        'item' => $item
    ]);
}
public function view()
{
    return CartItem::with('product')
        ->where('user_id', auth()->id())
        ->get();
}
public function remove($id)
{
    CartItem::where('user_id', auth()->id())->where('id', $id)->delete();

    return response()->json(['message' => 'Item removed']);
}


}
