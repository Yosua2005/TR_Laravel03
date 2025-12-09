<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Surfsidemedia\Shoppingcart\Facades\Cart;
use Surfsidemedia\Shoppingcart\Exceptions\InvalidRowIDException;


class WishlistController extends Controller
{
    public function index()
    {
        $items = Cart::instance('wishlist')->content();
        return view('wishlist',compact('items'));
    }
    public function add_to_wishlist(Request $request)
    {
        Cart::instance('wishlist')->add($request->id,$request->name,$request->quantity,$request->price)->associate('App\Models\Product');
        return redirect()->back();
    }

    public function remove_item($rowId)
    {
        Cart::instance('wishlist')->remove($rowId);
        return redirect()->back();
    }

    public function empty_wishlist()
    {
        Cart::instance('wishlist')->destroy();
        return redirect()->back();
    }

    public function move_to_cart($rowId)
    {
        try {
            $item = Cart::instance('wishlist')->get($rowId);
            Cart::instance('wishlist')->remove($rowId);
            // Perbaikan: Gunakan $item->id, bukan $item->rowId
            Cart::instance('cart')->add($item->id, $item->name, $item->qty, $item->price)->associate('App\Models\Product');
            return redirect()->back()->with('success', 'Item moved to cart.');
        } catch (InvalidRowIDException $e) {
            return redirect()->back()->with('error', 'Item not found in wishlist.');
        }
    }
}
