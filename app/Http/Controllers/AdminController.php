<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Category;
use App\Models\Coupon;
use App\Models\Order;
use App\Models\Product;
use App\Models\OrderItem;
use App\Models\Transaction;
use App\Models\Slide;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\File;
use Intervention\Image\Facades\Image;





class AdminController extends Controller
{
    public function index()
    {
        $orders = Order::orderBy('created_at','DESC')->get()->take(10);
        $dashboardDatas = DB::select("SELECT 
                            SUM(total) AS TotalAmount,
                            SUM(IF(status='ordered', total, 0)) AS TotalOrderedAmount,
                            SUM(IF(status='delivered', total, 0)) AS TotalDeliveredAmount,
                            SUM(IF(status='canceled', total, 0)) AS TotalCanceledAmount,
                            COUNT(*) AS Total,
                            SUM(IF(status='ordered', 1, 0)) AS TotalOrdered,
                            SUM(IF(status='delivered', 1, 0)) AS TotalDelivered,
                            SUM(IF(status='canceled', 1, 0)) AS TotalCanceled
                        FROM Orders
                        ");

        $monthlyDatas = DB::select("SELECT M.id As MonthNo, M.name as MonthName,
                        IFNULL(D.TotalAmount,0) As TotalAmount,
                        IFNULL(D.TotalOrderedAmount,0) As TotalOrderedAmount,
                        IFNULL(D.TotalDeliveredAmount,0) As TotalDeliveredAmount,
                        IFNULL(D.TotalCanceledAmount,0) As TotalCanceledAmount FROM month_names M
                        LEFT JOIN (SELECT DATE_FORMAT(created_at, '%b') As MonthName,
                        MONTH(created_at) As MonthNo,
                        sum(total) As TotalAmount,
                        sum(if(status='ordered',total,0)) As TotalOrderedAmount,
                        sum(if(status='delivered',total,0)) As TotalDeliveredAmount,
                        sum(if(status='canceled',total,0)) As TotalCanceledAmount
                        From Orders WHERE YEAR(created_at)=YEAR(NOW()) GROUP BY YEAR(created_at), MONTH(created_at), DATE_FORMAT(created_at, '%b')
                        Order By MONTH(created_at)) D On D.MonthNo=M.id;");


        $AmountM = implode(',', collect($monthlyDatas)->pluck('TotalAmount')->toArray());
        $OderAmounthM = implode(',', collect($monthlyDatas)->pluck('TotalOrderAmount')->toArray());
        $DeliveredAmounthM = implode(',', collect($monthlyDatas)->pluck('TotalDeliveredAmount')->toArray());
        $CanceledAmountM = implode(',', collect($monthlyDatas)->pluck('TotalCanceledAmount')->toArray());

        $TotalAmount = collect($monthlyDatas)->sum('TotalAmount');
        $TotalOrderTotalAmount = collect($monthlyDatas)->sum('TotalOrderAmount');
        $TotalDeliveredAmount = collect($monthlyDatas)->sum('TotalDeliveredAmount');
        $TotalCanceledAmount = collect($monthlyDatas)->sum('TotalCanceledAmount');

        return view('admin.index',compact('orders','dashboardDatas', 'AmountM','OderAmounthM', 'DeliveredAmounthM', 'CanceledAmountM', 'TotalAmount','TotalOrderTotalAmount', 'TotalDeliveredAmount', 'TotalCanceledAmount'));
    }

    public function brands()
    {
        $brands = Brand::orderBy('id', 'DESC')->paginate(10);
        return view('admin.brands', compact('brands'));
    }

    public function add_brand()
    {
        return view('admin.brand-add');
    }

    public function brand_store(Request $request)
    {
        $request->validate([
            'name'  => 'required',
            'slug'  => 'required|unique:brands,slug',
            'image' => 'mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $brand       = new Brand();
        $brand->name = $request->name;
        $brand->slug = Str::slug($request->name);
        $image          = $request->file('image');
        $file_extension = $image->extension();
        $file_name      = Carbon::now()->timestamp . '.' . $file_extension;
        $this->GenerateBrandThumbailsImage($image, $file_name);
        $brand->image = $file_name;
        $brand->save();
        return redirect()->route('admin.brands')->with('status', 'Brand has been added successfully.');
    }
    public function brand_edit($id)
    {
        $brand = Brand::find($id);
        return view('admin.brand-edit', compact('brand'));
    }

    public function brand_update(Request $request)
    {
        $request->validate([
            'name'  => 'required',
            'slug'  => 'required|unique:brands,slug' . $request->id,
            'image' => 'mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);
        $brand       = Brand::find($request->id);
        $brand->name = $request->name;
        $brand->slug = Str::slug($request->name);
        if ($request->hasFile('image')) {
            if (File::exists(public_path('uploads/brands/' . $brand->image))) {
                File::delete(public_path('uploads/brands/' . $brand->image));
            }
            $image          = $request->file('image');
            $file_extension = $image->extension();
            $file_name      = Carbon::now()->timestamp . '.' . $file_extension;
            $this->GenerateBrandThumbailsImage($image, $file_name);
            $brand->image = $file_name;
        }
       
        $brand->save();
        return redirect()->route('admin.brands')->with('status', 'Brand has been update successfully.');
    }

    public function GenerateBrandThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/brands');
        if (!file_exists($destinationPath)) {
        mkdir($destinationPath, 0755, true);
    }
     $img = Image::make($image->getRealPath())
     ->fit(124, 124)
     ->save($destinationPath . '/' . $imageName);
    }

    public function brand_delete($id)
    {
        $brand = Brand::find($id);
        if (File::exists(public_path('uploads/brands/' . $brand->image))) {
            File::delete(public_path('uploads/brands/' . $brand->image));
        }
        $brand->delete();
        return redirect()->route('admin.brands')->with('status', 'Brand has been deleted successfully.');
    }

    public function categories()
    {
        $categories = Category::orderBy('id', 'DESC')->paginate(10);
        return view('admin.categories', compact('categories'));
    }

    public function category_add()
    {
        return view('admin.category-add');
    }

    public function category_store(Request $request)
    {
        $request->validate([
            'name'  => 'required',
            'slug'  => 'required|unique:categories,slug',
            'image' => 'mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $category       = new Category();
        $category->name = $request->name;
        $category->slug = Str::slug($request->name);
          if ($request->hasFile('image')) { $image          = $request->file('image');
        $file_extension = $image->extension();
        $file_name      = Carbon::now()->timestamp . '.' . $file_extension;
        $this->GenerateCategoryThumbailsImage($image, $file_name);
        $category->image = $file_name;
    }
        $category->save();
       
        return redirect()->route('admin.categories')->with('status', 'Category has been added successfully.');
    }   

     public function GenerateCategoryThumbailsImage($image, $imageName)
    {
        $destinationPath = public_path('uploads/categories');
        if (!file_exists($destinationPath)) {
        mkdir($destinationPath, 0755, true);
    }
     $img = Image::make($image->getRealPath())
     ->fit(124, 124)
     ->save($destinationPath . '/' . $imageName);
    }

    public function category_edit($id)
    {
        $category = Category::find($id);
        return view('admin.category-edit', compact('category'));
    }

    public function category_update(Request $request)
    {
        $request->validate([
            'name'  => 'required',
            'slug'  => 'required|unique:categories,slug' . ',' . $request->id,
            'image' => 'mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);
        $category       = Category::find($request->id);
        $category->name = $request->name;
        $category->slug = Str::slug($request->name);
        if ($request->hasFile('image')) {
            if (File::exists(public_path('uploads/categories/' . $category->image))) {
                File::delete(public_path('uploads/categories/' . $category->image));
            }
            $image          = $request->file('image');
            $file_extension = $image->extension();
            $file_name      = Carbon::now()->timestamp . '.' . $file_extension;
            $this->GenerateCategoryThumbailsImage($image, $file_name);
            $category->image = $file_name;
        }
       
        $category->save();
        return redirect()->route('admin.categories')->with('status', 'Category has been update successfully.');
    }
    public function category_delete($id)
    {
        $category = Category::find($id);
        if (File::exists(public_path('uploads/categories/' . $category->image))) 
        {
            File::delete(public_path('uploads/categories/' . $category->image));
        }
        $category->delete();
        return redirect()->route('admin.categories')->with('status', 'Category has been deleted successfully.');
    }

    public function products()
    {
       $products = Product::orderBy('created_at', 'DESC')->paginate(10);
         return view('admin.products', compact('products'));
    }

    public function product_add()
    {
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands     = Brand::select('id', 'name')->orderBy('name')->get();
        return view('admin.product-add', compact('categories', 'brands'));
    }

    public function product_store(Request $request)
    {
        $request->validate([
            'name'          => 'required',
            'slug'          => 'required|unique:products,slug',
            'short_description' => 'required',
            'regular_price' => 'required',
            'sale_price'    => 'required',
            'SKU'           => 'required',
            'stock_status'  => 'required',
            'featured'     => 'required',
            'quantity'      => 'required',
            'category_id'   => 'required',
            'brand_id'      => 'required',
            'description'   => 'required',
            'image'         => 'nullable|mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $product                         = new Product();
        $product->name                   = $request->name;
        $product->slug                   = Str::slug($request->name);
        $product->short_description      = $request->short_description;
        $product->description            = $request->description;
        $product->regular_price          = $request->regular_price;
        $product->sale_price             = $request->sale_price;
        $product->SKU                    = $request->SKU;
        $product->stock_status           = $request->stock_status;
        $product->featured               = $request->featured;
        $product->quantity               = $request->quantity;
        $product->category_id            = $request->category_id;
        $product->brand_id               = $request->brand_id;  

        $current_timestamp = Carbon::now()->timestamp;

        if ($request->hasFile('image')) {
            $image          = $request->file('image');
            $imageName      = $current_timestamp . '.' . $image->extension();
            $this->GenerateProductThumbailsImage($image, $imageName);
            $product->image = $imageName;
        }

        $gallery_arr = array();
        $gallery_images = "";
        $counter = 1;

        if($request->hasFile('images'))
        {
            $allowedfileExtensions = ['jpeg','png','jpg','gif','svg'];
            $files = $request->file('images');
            foreach($files as $file)
            {
                $gextension = $file->getClientOriginalExtension();
                $gcheck = in_array($gextension, $allowedfileExtensions);
                if($gcheck)
                {
                    $gfileName =$current_timestamp . "_" . $counter . "." . $gextension;
                    $this->GenerateProductThumbailsImage($file, $gfileName);
                    array_push($gallery_arr, $gfileName);
                    $counter = $counter + 1;
                }
            }
            $gallery_images = implode(',', $gallery_arr);
        }
        $product->images = $gallery_images;
        $product->save();
        return redirect()->route('admin.products')->with('status', 'Product has been added successfully.');
    }

    public function GenerateProductThumbailsImage($image, $imageName)
    {
        $destinationPathThumbnail = public_path('uploads/products/thumbnails');
        $destinationPath = public_path('uploads/products/');
        $img = Image::make($image->Path());

        $img->fit(540, 680, function ($constraint) {
        $constraint->upsize();
    }, 'top');
        $img->resize(540,689,function ($constraint) {
            $constraint->aspectRatio();
        })->save($destinationPath . '/' . $imageName);     
}

public function product_edit($id)
    {
        $product    = Product::find($id);
        $categories = Category::select('id', 'name')->orderBy('name')->get();
        $brands     = Brand::select('id', 'name')->orderBy('name')->get();
        return view('admin.product-edit', compact('product', 'categories', 'brands'));
    }

public function product_update(Request $request)
    {
        $request->validate([
            'name'          => 'required',
            'slug'          => 'required|unique:products,slug' . ',' . $request->id,
            'short_description' => 'required',
            'regular_price' => 'required',
            'sale_price'    => 'required',
            'SKU'           => 'required',
            'stock_status'  => 'required',
            'featured'     => 'required',
            'quantity'      => 'required',
            'category_id'   => 'required',
            'brand_id'      => 'required',
            'description'   => 'required',
            'image'         => 'mimes:jpeg,png,jpg,gif,svg|max:2048',
        ]);

        $product                         = Product::find($request->id);
        $product->name                   = $request->name;
        $product->slug                   = Str::slug($request->name);
        $product->short_description      = $request->short_description;
        $product->description            = $request->description;
        $product->regular_price          = $request->regular_price;
        $product->sale_price             = $request->sale_price;
        $product->SKU                    = $request->SKU;
        $product->stock_status           = $request->stock_status;
        $product->featured               = $request->featured;
        $product->quantity               = $request->quantity;
        $product->category_id            = $request->category_id;
        $product->brand_id               = $request->brand_id; 
        $current_timestamp = Carbon::now()->timestamp;

        if ($request->hasFile('image')) 
        {
            if (File::exists(public_path('uploads/products/' . $product->image))) 
            {
                File::delete(public_path('uploads/products/' . $product->image));
            }
            if (File::exists(public_path('uploads/products/thumbnails/' . $product->image)))
            {
                File::delete(public_path('uploads/products/thumbnails/' . $product->image));
            }
            $image          = $request->file('image');
            $imageName      = $current_timestamp . '.' . $image->extension();
            $this->GenerateProductThumbailsImage($image, $imageName);
            $product->image = $imageName;
        }

        $gallery_arr = array();
        $gallery_images = "";
        $counter = 1;

        if($request->hasFile('images'))
        {
            foreach(explode(',', $product->images) as $old_image)
            {
                if (File::exists(public_path('uploads/products/' . $old_image))) 
                {
                    File::delete(public_path('uploads/products/' . $old_image));
                }
                if (File::exists(public_path('uploads/products/thumbnails/' . $old_image))) 
                {
                    File::delete(public_path('uploads/products/thumbnails/' . $old_image));
                }
            }
            $allowedfileExtensions = ['jpeg','png','jpg','gif','svg'];
            $files = $request->file('images');
            foreach($files as $file)
            {
                $gextension = $file->getClientOriginalExtension();
                $gcheck = in_array($gextension, $allowedfileExtensions);
                if($gcheck)
                {
                    $gfileName =$current_timestamp . "_" . $counter . "." . $gextension;
                    $this->GenerateProductThumbailsImage($file, $gfileName);
                    array_push($gallery_arr, $gfileName);
                    $counter = $counter + 1;
                }
            }
            $gallery_images = implode(',', $gallery_arr);
            $product->images = $gallery_images;
        }
        
        $product->save();
        return redirect()->route('admin.products')->with('status', 'Product has been update successfully.');
    }

    public function product_delete($id)
    {
        $product = Product::find($id);
        if (File::exists(public_path('uploads/products/' . $product->image))) 
        {
            File::delete(public_path('uploads/products/' . $product->image));
        }
        if (File::exists(public_path('uploads/products/thumbnails/' . $product->image))) 
        {
            File::delete(public_path('uploads/products/thumbnails/' . $product->image));
        }
        foreach(explode(',', $product->images) as $old_image)
            {
                if (File::exists(public_path('uploads/products/' . $old_image))) 
                {
                    File::delete(public_path('uploads/products/' . $old_image));
                }
                if (File::exists(public_path('uploads/products/thumbnails/' . $old_image))) 
                {
                    File::delete(public_path('uploads/products/thumbnails/' . $old_image));
                }
            }
        $product->delete();
        return redirect()->route('admin.products')->with('status', 'Product has been deleted successfully.');
    }

    public function coupons()
    {
        $coupons = Coupon::orderBy('expiry_date','DESC')->paginate(12);
        return view('admin.coupons', compact('coupons'));

    }

    public function coupon_add()
    {
        return view('admin.coupon-add');
    }

    public function coupon_store(Request $request)
    {
        $request->validate([
        'code' => 'required',
        'type' => 'required',
        'value' => 'required|numeric',
        'cart_value' => 'required|numeric',
        'expiry_date' => 'required|date',
    ]);
    
    $coupon = new Coupon();
    $coupon->code = $request->code;
    $coupon->type = $request->type;
    $coupon->value = $request->value;
    $coupon->cart_value = $request->cart_value;
    $coupon->expiry_date = $request->expiry_date;
    $coupon->save();
    
    return redirect()->route('admin.coupons')->with('status','coupon has been add successfully!');
    }

    public function coupon_edit($id)
    {
        $coupon = Coupon::find($id);
        return view('admin.coupon-edit',compact('coupon'));
    }

    public function coupon_update(Request $request)
    {
        $request->validate([
        'code' => 'required',
        'type' => 'required',
        'value' => 'required|numeric',
        'cart_value' => 'required|numeric',
        'expiry_date' => 'required|date',
    ]);
        $coupon = Coupon::find($request->id);
        $coupon->code = $request->code;
        $coupon->type = $request->type;
        $coupon->value = $request->value;
        $coupon->cart_value = $request->cart_value;
        $coupon->expiry_date = $request->expiry_date;
        $coupon->save();
        return redirect()->route('admin.coupons')->with('status','coupon has been update successfully!');
    }

    public function coupon_delete($id)
    {
        $coupon = Coupon::find($id);
        $coupon->delete();
        return redirect()->route('admin.coupons')->with('status','coupon has been deleted successfully');
    }

    public function orders()
    {
        $orders = Order::orderBy('created_at','DESC')->paginate(12);
        return view('admin.orders',compact('orders'));
    }

    public function order_details($order_id)
    {
        $order = Order::find($order_id);
        $orderItems = OrderItem::where('order_id',$order_id)->orderBy('id')->paginate(12);
        $transaction = Transaction::where('order_id',$order_id)->first();
        return view('admin.order-details',compact('order','orderItems','transaction'));
    }

    public function update_order_status(Request $request)
    {
        $order = Order::find($request->order_id);
        $order->status =$request->order_status;
        if($request->order_status == 'delivered')
        {
            $order->delivered_date = Carbon::now();
        }
        else if($request->order_status == 'canceled')
        {
            $order->canceled_date = Carbon::now();
        }
        $order->save();

        if($request->order_status == 'delivered')
        {
           $transaction = Transaction::where('order_id', $request->order_id)->first();
           $transaction->status = 'approved';
           $transaction->save();
        }
        return back()->with("status","status changed successfully!");
    }

    public function slides()
    {
        $slides = Slide::orderBy('id','DESC')->paginate(12);
        return view('admin.slides',compact('slides'));
    }
    
    public function slide_add()
    {
        return view('admin.slide-add');
    }

    public function slide_store(Request $request)
    {
        $request->validate([
            'tagline' => 'required',
            'title' => 'required',
            'subtitle' => 'required',
            'link' => 'required',
            'status' => 'required|numeric',
            'image' => 'required|mimes:png,jpg,jpeg|max:2048'
        ]);
        
            $slide = new Slide();
            $slide->tagline = $request->tagline;
            $slide->title = $request->title;
            $slide->subtitle = $request->subtitle;
            $slide->link = $request->link;
            $slide->status = $request->status;

            $image = $request->file('image');
            $file_extention = $request->file('image')->extension();
            $file_name = carbon::now()->timestamp.'.'.$file_extention;
            $this->GenerateSlideThumbailsImage($image, $file_name);
            $slide->image = $file_name;
            $slide->save();
            return redirect()->route('admin.slides')->with('status', "Slide added successfully!");
        }

        public function GenerateSlideThumbailsImage($image, $imageName)
        {
            $destinationPath = public_path('uploads/slides');
            $img = Image::make($image->getPathName());
            $img->fit(400, 690, function ($constraint) {
                $constraint->upsize();
            });
            $img->save($destinationPath . '/' . $imageName);
        }

        public function slide_edit($id)
        {
            $slide = Slide::find($id);
            return view('admin.slide-edit',compact('slide'));
        }

        public function slide_update(Request $request)
        {
            $request->validate([
                'tagline' => 'required',
                'title' => 'required',
                'subtitle' => 'required',
                'link' => 'required',
                'status' => 'required',
                'image' => 'mimes:png,jpg,jpeg|max:2048'
            ]);

            $slide = Slide::find($request->id);
            if (!$slide) {
                return redirect()->back()->with('error', 'Slide not found!');
            }

            $slide->tagline = $request->tagline;
            $slide->title = $request->title;
            $slide->subtitle = $request->subtitle;
            $slide->link = $request->link;
            $slide->status = $request->status;
            if ($request->hasFile('image')) 
            {
                if (File::exists(public_path('uploads/slides/'.$slide->image))) {
                    File::delete(public_path('uploads/slides/'.$slide->image));
                }
                $image = $request->file('image');
                $file_name = time().'.'.$image->extension();
                $this->GenerateSlideThumbailsImage($image, $file_name);
                $slide->image = $file_name;
            }
            $slide->save();
            return redirect()->route('admin.slides')->with('status', "Slide update successfully!");
        }

        public function slide_delete($id)
        {
            $slide = Slide::find($id);
            if(File::exists(public_path('uploads/slides').'/'.$slide->image))
            {
                File::delete(public_path('uploads/slides').'/'.$slide->image);
            }
            $slide->delete();
            return redirect()->route('admin.slides')->with("status","Slide deleted successfully!");
        }

}
