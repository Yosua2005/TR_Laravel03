<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Transaction;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;
use Surfsidemedia\Shoppingcart\Facades\Cart;

class CartController extends Controller
{
    // Fungsi untuk menghilangkan koma ribuan
    private function clean($value)
    {
        return floatval(str_replace(',', '', $value));
    }

    public function index()
    {
        $items = Cart::instance('cart')->content();
        return view('cart', compact('items'));
    }

    public function add_to_cart(Request $request)
    {
        Cart::instance('cart')->add($request->id,$request->name,$request->quantity,$request->price)
            ->associate('App\Models\Product');
        return redirect()->back();
    }

    public function increase_cart_quantity($rowId)
    {
        $product = Cart::instance('cart')->get($rowId);
        Cart::instance('cart')->update($rowId, $product->qty + 1);
        return redirect()->back();
    }

    public function decrease_cart_quantity($rowId)
    {
        $product = Cart::instance('cart')->get($rowId);
        Cart::instance('cart')->update($rowId, $product->qty - 1);
        return redirect()->back();
    }

    public function remove_item($rowId)
    {
        Cart::instance('cart')->remove($rowId);
        return redirect()->back();
    }

    public function empty_cart()
    {
        Cart::instance('cart')->destroy();
        return redirect()->back();
    }

    public function apply_coupon_code(Request $request)
    {
        $coupon_code = $request->coupon_code;

        if($coupon_code)
        {
            $coupon = Coupon::where('code',$coupon_code)
                ->where('expiry_date','>=',Carbon::today())
                ->where('cart_value','<=',$this->clean(Cart::instance('cart')->subtotal()))
                ->first();

            if(!$coupon)
                return back()->with('error','Invalid coupon code!');

            Session::put('coupon',[
                'code' => $coupon->code,
                'type' => $coupon->type,
                'value' => $coupon->value,
                'cart_value' => $coupon->cart_value
            ]);

            $this->calculateDiscount();
            return back()->with('success','Coupon has been applied!');
        }

        return back()->with('error','Invalid coupon code!');
    }

    public function calculateDiscount()
    {
        if(!Session::has('coupon')) return;

        $subtotal = $this->clean(Cart::instance('cart')->subtotal());
        $discount = 0;

        if(Session::get('coupon')['type'] == 'fixed')
            $discount = Session::get('coupon')['value'];
        else
            $discount = ($subtotal * Session::get('coupon')['value']) / 100;

        $subtotalAfter = $subtotal - $discount;
        $taxAfter = ($subtotalAfter * config('cart.tax')) / 100;
        $totalAfter = $subtotalAfter + $taxAfter;

        Session::put('discounts',[
            'discount' => $discount,
            'subtotal' => $subtotalAfter,
            'tax'      => $taxAfter,
            'total'    => $totalAfter
        ]);
    }

    public function remove_coupon_code()
    {
        Session::forget('coupon');
        Session::forget('discounts');
        return back()->with('success', 'Coupon removed!');
    }

    public function checkout()
    {
        if(!Auth::check()) return redirect()->route('login');

        $address = Address::where('user_id', Auth::id())
                          ->where('is_default',1)
                          ->first();

        return view('checkout',compact('address'));
    }

    public function place_an_order(Request $request)
    {
        $user_id = Auth::id();
        $address = Address::where('user_id',$user_id)->where('is_default',true)->first();

        if(!$address)
        {
            $request->validate([
                'name'      => 'required|max:100',
                'phone'     => 'required|numeric',
                'zip'       => 'required|numeric',
                'state'     => 'required',
                'city'      => 'required',
                'address'   => 'required',
                'locality'  => 'required',
            ]);

            $address = new Address();
            $address->fill($request->all());
            $address->country = '';
            $address->user_id = $user_id;
            $address->is_default = true;
            $address->save();
        }

        $this->setAmountforCheckout();

        $checkout = Session::get('checkout');

        $order = new Order();
        $order->user_id = $user_id;
        $order->subtotal = $this->clean($checkout['subtotal']);
        $order->discount = $this->clean($checkout['discount']);
        $order->tax      = $this->clean($checkout['tax']);
        $order->total    = $this->clean($checkout['total']);
        
        $order->name     = $address->name;
        $order->phone    = $address->phone;
        $order->locality = $address->locality;
        $order->address  = $address->address;
        $order->city     = $address->city;
        $order->state    = $address->state;
        $order->country  = $address->country;
        $order->landmark = $address->landmark;
        $order->zip      = $address->zip;

        $order->save();

        foreach (Cart::instance('cart')->content() as $item)
        {
            $orderItem = new OrderItem();
            $orderItem->product_id = $item->id;
            $orderItem->order_id   = $order->id;
            $orderItem->price      = $item->price;
            $orderItem->quantity   = $item->qty;
            $orderItem->save();
        }

        if($request->mode == "cod")
        {
            $transaction = new Transaction();
            $transaction->user_id = $user_id;
            $transaction->order_id = $order->id;
            $transaction->mode = "cod";
            $transaction->status = "pending";
            $transaction->save();
        }

        Cart::instance('cart')->destroy();
        Session::forget(['checkout','coupon','discounts']);

        Session::put('order_id',$order->id);
        return redirect()->route('cart.order.confirmation');
    }

    public function setAmountforCheckout()
    {
        if(Cart::instance('cart')->content()->count() == 0)
        {
            Session::forget('checkout');
            return;
        }

        if(Session::has('discounts'))
        {
            $d = Session::get('discounts');

            Session::put('checkout',[
                'discount' => $d['discount'],
                'subtotal' => $d['subtotal'],
                'tax'      => $d['tax'],
                'total'    => $d['total'],
            ]);
        }
        else{
            Session::put('checkout',[
                'discount' => 0,
                'subtotal' => $this->clean(Cart::instance('cart')->subtotal()),
                'tax'      => $this->clean(Cart::instance('cart')->tax()),
                'total'    => $this->clean(Cart::instance('cart')->total()),
            ]);
        }
    }

    public function order_confirmation()
    {
        if(Session::has('order_id'))
        {
            $order = Order::find(Session::get('order_id'));
            return view('order-confirmation', compact('order'));
        }

        return redirect()->route('cart.index')->with('error','No order found!');
    }
}
