<?php

namespace App\Http\Controllers;

use App\Models\Cart;
use App\Models\CartItem;
use App\Models\Product;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class CartController extends Controller
{
    public function addToCart(Request $request)
    {
        $request->validate([
            'product_id' => 'required|exists:products,id',
            'quantity' => 'required|integer|min:1',
        ]);

        //get correct user logged in
        //tha na ke add to cart
        $user = $request->user();

        //tha ke add to cart nv
        $cart = Cart::firstOrCreate([
            'user_id' => $user->id,
            'status' => 'active',
        ]);
        //ber vea mean hx yng bach add tt teh
        $cartItem = $cart->items()->where('product_id', $request->product_id)->first();
        if($cartItem){
            $cartItem->quantity += $request->quantity;
            $cartItem->save();
            //update price
            $cartItem->price = $cartItem->quantity * $cartItem->product->price;
            $cartItem->save();
        }
        else{
            $cart->items()->create([
                'product_id' => $request->product_id,
                'quantity' => $request->quantity,
                'price' => $request->price,
            ]);
        }
        //update cart price
        $cart->price = $cart->items->sum('price');
        $cart->save();
        return response()->json([
            'message' => 'Product added to cart successfully',
            'cart' => $cart->load('items.product')
        ],200);
        

    }

    public function viewCart(Request $request)
    {
        //get correct user logged in
        $user = $request->user();

        //get cart by user id and status active
        $cart = Cart::where('user_id', $user->id)->where('status', 'active')->with('items.product')->first(
            [
                'id',
                'user_id',
                'total',
                'status',
            ]
        );
        
        if(!$cart){
            return response()->json([
                'cart' => [],
                'total' => 0,
                'total_items' => 0,
            ],200);
        }

        $cartItem = $cart->items;
        $total = 0;
        $count = 0;
        foreach($cartItem as $item){
            $total += $item->price;
            $count += $item->quantity;

            $item->product->image = asset($item->product->image) ? asset('storage/'.$item->product->image) : null;
        }
        return response()->json([
            'cart_items' => $cartItem,
            'total' => $total,
            'total_items' => $count,
        ],200);
    }

    //remove from cart
    public function removeFromCart($proId){
        $user = Auth::user();
        $cart = Cart::where('user_id', $user->id)->where('status', 'active')->first();

        //get cart from database
        if($cart == null){
            return response()->json([
                'message' => 'Cart is empty',
            ],404); 
        }
        //if cart not null continue
        $cartItem = $cart->items()->where('product_id', $proId)->first();


        if($cartItem == null){
            return response()->json([
                'message' => 'Product not found in cart',
            ],404);
        }
        $cartItem->delete();
        //update cart price
        $cart->total = $cart->items->sum('price');
        $cart->save();
        return response()->json([
            'message' => 'Product removed from cart successfully',
            'cart' => $cart->load('items.product')
        ],200);

    }

    public function clearCart(){
        $user = Auth::user();
        $cartIds = [];
        $carts = Cart::where('user_id', $user->id)->where('status', 'active')->get();
        if(!$carts){
            return response()->json([
                'message' => 'Cart is  empty'
            ],404);
        }
        foreach($carts as $cart){
            $cartIds[] = $cart->id;
        }
        CartItem::whereIn('cart_id', $cartIds)->delete();
        Cart::where('user_id', $user->id)->where('status', 'active')->delete();
        return response()->json([
             'message' => 'Cart cleared successfully'
        ],200);
    }
}
