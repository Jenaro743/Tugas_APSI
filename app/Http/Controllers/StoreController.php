<?php
namespace App\Http\Controllers;

use App\Models\{Order,OrderItem,Product,User};
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{Auth,DB,Hash,Password};
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

// Controller utama aplikasi toko: katalog, keranjang, checkout, dan dashboard.
class StoreController extends Controller
{
 // KATALOG: filter katalog aksesoris dan daftar informasi game.
 public function home(Request $r){
  $accessories=Product::query()->where('platform','Aksesoris');
  if($r->filled('q'))$accessories->where(function($search)use($r){$search->where('name','like','%'.$r->q.'%')->orWhere('category','like','%'.$r->q.'%');});
  $accessories=$accessories->orderBy('category')->orderBy('name')->paginate(12,['*'],'accessory_page');
  $games=Product::query()->whereIn('platform',['PS3','PS4'])->where('category','!=','Konsol');
  if($r->filled('game_q'))$games->where(function($search)use($r){$search->where('name','like','%'.$r->game_q.'%')->orWhere('category','like','%'.$r->game_q.'%')->orWhere('platform','like','%'.$r->game_q.'%');});
  $games=$games->orderBy('platform')->orderBy('category')->orderBy('name')->get();
  return view('store',['accessories'=>$accessories,'games'=>$games]);
 }
 // PRIORITAS STOK: hitung ranking aksesoris dan konsol PlayStation dari stok rendah dan jumlah penjualan.
 private function stockPriorities(){
  $products=Product::query()
   ->where(function($query){
    $query->where('platform','Aksesoris')
     ->orWhere(function($query){
      $query->whereIn('platform',['PS3','PS4'])->where('category','Konsol');
     });
   })
   ->orderBy('category')->orderBy('name')->get();
  $sales=collect();
  if($products->isNotEmpty()){
   $sales=DB::table('order_items')
    ->join('orders','orders.id','=','order_items.order_id')
    ->whereIn('order_items.product_id',$products->modelKeys())
    ->where('orders.payment_status','Lunas')
    ->where('orders.status','!=','Dibatalkan')
    ->groupBy('order_items.product_id')
    ->select('order_items.product_id',DB::raw('SUM(order_items.quantity) as units_sold'))
    ->pluck('units_sold','product_id');
  }
  $rankedSales=$products->mapWithKeys(fn($product)=>[$product->id=>(int)($sales[$product->id]??0)])->sortDesc();
  $purchaseRanks=[];
  $rank=0;
  $position=0;
  $previousUnits=null;
  foreach($rankedSales as $productId=>$unitsSold){
   $position++;
   if($unitsSold===0){
    $purchaseRanks[$productId]=null;
   }else{
    if($previousUnits===null||$unitsSold!==$previousUnits)$rank=$position;
    $purchaseRanks[$productId]=$rank;
   }
   $previousUnits=$unitsSold;
  }
  $minPositiveStock=$products->where('stock','>',0)->min('stock');
  $maxSales=$sales->max() ?? 0;
  return $products->map(function($product) use($sales,$purchaseRanks,$minPositiveStock,$maxSales){
   $unitsSold=(int)($sales[$product->id] ?? 0);
   $stockScore=$product->stock===0 ? 1 : $minPositiveStock/$product->stock;
   $salesScore=$maxSales>0 ? $unitsSold/$maxSales : 0;
   $product->units_sold=$unitsSold;
   $product->purchase_rank=$purchaseRanks[$product->id];
   $product->saw_score=round(($stockScore*0.6)+($salesScore*0.4),4);
   return $product;
  })->sortByDesc('saw_score')->values();
 }
 // ATURAN STOK: game, jasa, dan aksesoris punya aturan ketersediaan berbeda.
 private function hasUnlimitedStock(Product $product): bool {
  return $product->platform==='Jasa'||(in_array($product->platform,['PS3','PS4'],true)&&strcasecmp(trim($product->category),'Konsol')!==0);
 }
 public function product(Product $product){return view('product',['product'=>$product]);}
 public function cart(){
  $deliverySlots=[10,12,14,16,18];
  $deliveryNow=\Illuminate\Support\Carbon::now('Asia/Jakarta');
  $deliveryDateValue=old('delivery_date',$deliveryNow->toDateString());
  $deliverySlotValue=old('delivery_slot');
  if(!$deliverySlotValue){
   $deliverySlotValue=collect($deliverySlots)->first(fn($hour)=>$deliveryNow->copy()->setTime($hour,0)->gt($deliveryNow));
   if($deliverySlotValue===null){
    $deliveryDateValue=$deliveryNow->copy()->addDay()->toDateString();
    $deliverySlotValue=10;
   }
  }
  return view('customer',['section'=>'cart','orders'=>collect(),'deliverySlots'=>$deliverySlots,'deliveryNow'=>$deliveryNow,'deliveryDateValue'=>$deliveryDateValue,'deliverySlotValue'=>$deliverySlotValue]);
 }
 public function customerOrders(){return view('customer',['section'=>'orders','orders'=>Order::where('user_id',Auth::id())->latest()->get()]);}
 public function login(){return view('login');}
 public function forgotPassword(){return view('forgot-password');}
 public function sendPasswordResetLink(Request $r){
  $data=$r->validate(['email'=>'required|email']);
  $supportedUser=User::where('email',$data['email'])->where('active',true)->whereIn('role',['admin','customer'])->exists();
  if(!$supportedUser)return back()->with('status','Jika email tersebut terdaftar, tautan reset password akan dikirim ke alamat tersebut.');
  $status=Password::sendResetLink($data);
  if($status===Password::RESET_THROTTLED)return back()->withErrors(['email'=>'Tunggu sebentar sebelum meminta tautan reset baru.'])->onlyInput('email');
  return back()->with('status','Jika email tersebut terdaftar, tautan reset password akan dikirim ke alamat tersebut.');
 }
 public function resetPassword(Request $r,string $token){return view('reset-password',['token'=>$token,'email'=>$r->query('email')]);}
 public function updatePassword(Request $r){
  $data=$r->validate(['token'=>'required','email'=>'required|email','password'=>'required|string|min:8|confirmed']);
  $status=Password::reset($data,function(User $user,string $password){
   $user->forceFill(['password'=>Hash::make($password),'remember_token'=>Str::random(60)])->save();
   event(new PasswordReset($user));
  });
  if($status===Password::PASSWORD_RESET)return redirect()->route('login')->with('status','Password berhasil direset. Silakan login.');
  $message=$status===Password::INVALID_TOKEN?'Tautan reset tidak valid atau sudah kedaluwarsa.':'Tunggu sebentar sebelum mencoba kembali.';
  return back()->withErrors(['email'=>$message])->withInput($r->only('email'));
 }
 public function authenticate(Request $r){
  $data=$r->validate(['identifier'=>'required|string','password'=>'required|string']);
  $user=User::where(fn($query)=>$query->where('staff_id',$data['identifier'])->orWhere('email',$data['identifier']))->where('active',true)->whereIn('role',['admin','customer'])->first();
  if(!$user||!Hash::check($data['password'],$user->password))return back()->withErrors(['identifier'=>'ID, email, atau password tidak sesuai.'])->onlyInput('identifier');
  Auth::login($user);
  $r->session()->regenerate();
  return redirect()->route($user->role==='customer'?'home':'dashboard');
 }
 public function registerCustomer(Request $r){
  $data=$r->validate(['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>'required|string|min:8|confirmed']);
  $customer=User::create(['name'=>$data['name'],'email'=>$data['email'],'password'=>$data['password'],'role'=>'customer','active'=>true]);
  Auth::login($customer);
  $r->session()->regenerate();
  return redirect()->route('home');
 }
 public function logout(Request $r){Auth::logout();$r->session()->invalidate();$r->session()->regenerateToken();return redirect()->route('home');}
 // DASHBOARD: hanya admin yang dapat mengelola produk, stok, dan pesanan.
 public function dashboard(){
  $u=Auth::user();
  if(!$u)return redirect()->route('login');
  if($u->role==='customer')return redirect()->route('customer.orders');
  abort_unless($u->role==='admin',403);
  $orders=Order::with('items')->latest()->paginate(15);
  $availableStock=Product::where('platform','Aksesoris')->orWhere(function($query){$query->whereIn('platform',['PS3','PS4'])->where('category','Konsol');})->sum('stock');
  $paidToday=Order::whereDate('created_at',today())->where('payment_status','Lunas')->where('status','!=','Dibatalkan');
  $dailySales=Order::query()
   ->selectRaw('DATE(created_at) as sales_date, COUNT(*) as transaction_count, SUM(total) as revenue')
   ->where('payment_status','Lunas')
   ->where('status','!=','Dibatalkan')
   ->groupByRaw('DATE(created_at)')
   ->orderByDesc('sales_date')
   ->get();
  $stats=['products'=>Product::count(),'stock'=>$availableStock,'daily_sales'=>(clone $paidToday)->sum('total'),'daily_paid_orders'=>$paidToday->count()];
  return view('staff',['orders'=>$orders,'dailySales'=>$dailySales,'products'=>Product::orderBy('name')->get(),'stockPriorities'=>$this->stockPriorities(),'stats'=>$stats]);
 }
 // KERANJANG: hanya aksesoris yang dapat dibeli.
 public function addCart(Request $r,Product $product){
  if($product->platform!=='Aksesoris')return back()->withErrors(['cart'=>'Game dan konsol hanya tersedia sebagai informasi. Hanya aksesoris yang dapat dipesan.']);
  if($product->price<1||$product->stock<1)return back()->withErrors(['cart'=>'Aksesoris tidak tersedia untuk dibeli.']);
  $cart=session('cart',[]);
  $qty=($cart[$product->id]??0)+1;
  if($qty>$product->stock)return back()->withErrors(['cart'=>'Jumlah melebihi stok.']);
  $cart[$product->id]=$qty;
  $r->session()->put('cart',$cart);
  return back()->with('ok','Ditambahkan ke keranjang.');
 }
 public function updateCart(Request $r,Product $product){
  if($product->platform!=='Aksesoris')return back()->withErrors(['cart'=>'Game dan konsol tidak dapat dipesan. Hapus item tersebut dari keranjang.']);
  $d=$r->validate(['quantity'=>'required|integer|min:1']);
  abort_if($d['quantity']>$product->stock,422);
  $c=session('cart',[]);
  $c[$product->id]=$d['quantity'];
  $r->session()->put('cart',$c);
  return back();
 }
 public function removeCart(Request $r,Product $product){$c=session('cart',[]);unset($c[$product->id]);$r->session()->put('cart',$c);return back();}
 // CHECKOUT: validasi data pembeli, kurangi stok, lalu buat pesanan dan item pesanan.
 public function checkout(Request $r){
  $d=$r->validate([
   'customer_name'=>'required|string|max:120',
   'whatsapp'=>'required|string|max:30',
   'delivery_address'=>'required|string|max:1000',
   'delivery_date'=>'required|date_format:Y-m-d',
   'delivery_slot'=>['required',Rule::in(['10','12','14','16','18'])],
   'payment_method'=>['required',Rule::in(['QRIS (DEMO)','COD'])],
  ]);
  $deliveryNow=\Illuminate\Support\Carbon::now('Asia/Jakarta');
  if($d['delivery_date']<$deliveryNow->toDateString())return back()->withErrors(['delivery_date'=>'Pilih tanggal pengantaran hari ini atau setelahnya.'])->withInput();
  $deliveryAt=\Illuminate\Support\Carbon::parse($d['delivery_date'],'Asia/Jakarta')->setTime((int)$d['delivery_slot'],0);
  if($deliveryAt->lessThanOrEqualTo($deliveryNow))return back()->withErrors(['delivery_slot'=>'Pilih slot pengantaran yang masih tersedia.'])->withInput();
  $cart=session('cart',[]);
  abort_if(!$cart,422,'Keranjang kosong');
  foreach($cart as $productId=>$quantity){
   if(Product::whereKey($productId)->value('platform')!=='Aksesoris')return back()->withErrors(['cart'=>'Game dan konsol hanya tersedia sebagai informasi. Hapus item tersebut dari keranjang untuk melanjutkan.'])->withInput();
  }
  $order=DB::transaction(function()use($cart,$d,$r,$deliveryAt){
   $items=[];
   $total=0;
   foreach($cart as $id=>$qty){
    $p=Product::whereKey($id)->lockForUpdate()->firstOrFail();
    abort_if($p->platform!=='Aksesoris',422,'Hanya aksesoris yang dapat dipesan.');
    $service=$p->platform==='Jasa';
    $unlimitedStock=$this->hasUnlimitedStock($p);
    if(!$service)abort_if((!$unlimitedStock&&$qty>$p->stock)||$p->price<1,422,'Stok atau harga berubah.');
    if(!$unlimitedStock)$p->decrement('stock',$qty);
    $sub=$service?0:$p->price*$qty;
    $total+=$sub;
    $items[]=[$p,$qty,$sub];
   }
   $o=Order::create(['number'=>'RX-'.now()->format('ymd').'-'.strtoupper(substr(bin2hex(random_bytes(4)),0,6)),'customer_name'=>$d['customer_name'],'whatsapp'=>$d['whatsapp'],'delivery_address'=>$d['delivery_address'],'delivery_at'=>$deliveryAt,'total'=>$total,'payment_method'=>$d['payment_method'],'payment_status'=>'Belum Dibayar','status'=>'Menunggu','user_id'=>Auth::id()]);
   foreach($items as [$p,$qty,$sub]){
    $unitPrice=$p->platform==='Jasa'?0:$p->price;
    OrderItem::create(['order_id'=>$o->id,'product_id'=>$p->id,'product_name'=>$p->name,'platform'=>$p->platform,'quantity'=>$qty,'unit_price'=>$unitPrice,'subtotal'=>$sub]);
   }
   return $o;
  });
  $r->session()->forget('cart');
  if($d['payment_method']==='COD')return redirect()->route('customer.orders')->with('ok','Pesanan dibuat. Pembayaran dilakukan saat barang diterima.');
  return redirect()->route('payment',$order);
 }
 public function payment(Order $order){
  abort_unless($order->user_id===Auth::id()&&$order->payment_method==='QRIS (DEMO)',403);
  if($order->payment_status==='Lunas')return redirect()->route('receipt',$order);
  $order->load('items');
  return view('payment',['order'=>$order]);
 }
 public function receipt(Order $order){
  if(Auth::user()->role==='customer'){
   abort_unless($order->user_id===Auth::id(),403);
   if($order->payment_status!=='Lunas'){
    if($order->payment_method==='QRIS (DEMO)')return redirect()->route('payment',$order);
    return redirect()->route('customer.orders');
   }
  }else{
   abort_unless(Auth::user()->role==='admin',403);
  }
  $order->load('items');
  return view('receipt',['order'=>$order,'printMode'=>false]);
 }
 public function printReceipt(Order $order){abort_unless($order->payment_status==='Lunas',403);$order->load('items');return view('receipt',['order'=>$order,'printMode'=>true]);}
 // PRODUK BARU: tentukan aturan harga/stok berdasarkan jenis dan kategori.
 public function createProduct(Request $r){
  $isPlaystation=in_array($r->input('platform'),['PS3','PS4'],true);
  $isConsole=$isPlaystation&&strcasecmp(trim($r->input('category','')),'Konsol')===0;
  $isGame=$isPlaystation&&!$isConsole;
  $d=$r->validate(['name'=>'required|string|max:150','platform'=>['required',Rule::in(['PS3','PS4','Aksesoris','Jasa'])],'category'=>'required|string|max:80','price'=>$isGame?'required|integer|min:1':'nullable|integer|min:0','stock'=>'nullable|integer|min:0','description'=>'nullable|string','image'=>'nullable|image|max:2048']);
  if($d['platform']==='Jasa'){
   $d['price']=0;
   $d['stock']=2147483647;
  }elseif($isConsole){
   $d['category']='Konsol';
   if(!isset($d['price'])||!isset($d['stock']))return back()->withErrors(['stock'=>'Harga dan stok konsol wajib diisi.']);
  }elseif($isGame){
   $d['stock']=2147483647;
  }elseif(!isset($d['price'])||!isset($d['stock'])){
   return back()->withErrors(['price'=>'Harga dan stok wajib diisi untuk produk.']);
  }
  if($r->hasFile('image'))$d['image']=$r->file('image')->store('products','public');
  Product::create($d);
  return back()->with('ok','Produk disimpan.');
 }
 public function editProduct(Request $r,Product $product){
  $isPlaystation=in_array($r->input('platform'),['PS3','PS4'],true);
  $isConsole=$isPlaystation&&strcasecmp(trim($r->input('category','')),'Konsol')===0;
  $isGame=$isPlaystation&&!$isConsole;
  $d=$r->validate(['name'=>'required|string|max:150','platform'=>['required',Rule::in(['PS3','PS4','Aksesoris','Jasa'])],'category'=>'required|string|max:80','price'=>$isGame?'required|integer|min:1':'nullable|integer|min:0','stock'=>'nullable|integer|min:0','description'=>'nullable|string','image'=>'nullable|image|max:2048']);
  if($d['platform']==='Jasa'){
   $d['price']=0;
   $d['stock']=2147483647;
  }elseif($isConsole){
   $d['category']='Konsol';
   if(!isset($d['price'])||!isset($d['stock']))return back()->withErrors(['stock'=>'Harga dan stok konsol wajib diisi.']);
  }elseif($isGame){
   $d['stock']=2147483647;
  }elseif(!isset($d['price'])||!isset($d['stock'])){
   return back()->withErrors(['price'=>'Harga dan stok wajib diisi untuk produk.']);
  }
  if($r->hasFile('image'))$d['image']=$r->file('image')->store('products','public');
  $product->update($d);
  return back()->with('ok','Produk diperbarui.');
 }
 public function deleteProduct(Product $product){$product->delete();return back()->with('ok','Produk atau jasa berhasil dihapus.');}
 public function stock(Request $r,Product $product){abort_unless($product->platform==='Aksesoris'||(in_array($product->platform,['PS3','PS4'],true)&&strcasecmp(trim($product->category),'Konsol')===0),404);$d=$r->validate(['change'=>'required|integer|not_in:0']);DB::transaction(function()use($product,$d,$r){$p=Product::whereKey($product->id)->lockForUpdate()->first();$after=$p->stock+$d['change'];abort_if($after<0,422,'Stok tidak boleh negatif.');$p->update(['stock'=>$after]);DB::table('stock_logs')->insert(['product_id'=>$p->id,'user_id'=>Auth::id(),'before_stock'=>$p->stock-$d['change'],'change'=>$d['change'],'after_stock'=>$after,'type'=>$d['change']>0?'Penambahan':'Pengurangan','created_at'=>now(),'updated_at'=>now()]);});return back()->with('ok','Stok diperbarui.');}
 public function orderStatus(Request $r,Order $order){$d=$r->validate(['status'=>['required',Rule::in(['Diproses','Siap Diantar','Dalam Pengantaran','Selesai','Dibatalkan'])],'payment_status'=>['nullable',Rule::in(['Lunas'])]]);if(isset($d['payment_status'])&&!in_array($order->payment_method,['COD','QRIS (DEMO)'],true))abort(422,'Metode pembayaran tidak didukung.');$order->update(['status'=>$d['status'],'payment_status'=>$d['payment_status']??$order->payment_status]);return back()->with('ok','Pesanan diperbarui.');}
}
