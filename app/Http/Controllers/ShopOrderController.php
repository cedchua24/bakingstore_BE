<?php

namespace App\Http\Controllers;

use App\Models\ShopOrder;
use App\Models\ReducedStock;
use App\Models\ShopOrderTransaction;
use App\Models\BranchStockTransaction;
use App\Models\Product;
use App\Models\ModeOfPayment;
use App\Models\Discount;
use App\Models\OutOfStockHistory;
use App\Models\MarkUpProduct;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Mail;
use Carbon\Carbon;


class ShopOrderController extends Controller
{
    public function fetchDiscountSummary(Request $request)
    {
        $validated = $request->validate([
            'date_from' => 'required|date_format:Y-m-d',
            'date_to' => 'required|date_format:Y-m-d|after_or_equal:date_from',
        ]);

        $summary = DB::table('discount')
            ->join('shop_order', 'shop_order.id', '=', 'discount.shop_order_id')
            ->join('shop_order_transaction as sot', 'sot.id', '=', 'shop_order.shop_transaction_id')
            ->where('discount.loss_amount', '<', 0)
            ->whereDate('sot.date', '>=', $validated['date_from'])
            ->whereDate('sot.date', '<=', $validated['date_to'])
            ->selectRaw('COALESCE(SUM(discount.loss_amount), 0) as loss_amount')
            ->selectRaw('COALESCE(SUM(shop_order.shop_order_total_price), 0) as shop_order_total_price')
            ->first();

        return response()->json($summary);
    }

    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
    {
        $shopOrder = ShopOrder::all();
        return response()->json($shopOrder); 
    }
    

      public function fetchShopOrder($id)
    {
        
        $data = DB::table('shop_order')
            ->join('mark_up_product as mup', 'mup.id', '=', 'shop_order.mark_up_product_id')
            ->join('products', 'products.id', '=', 'mup.product_id')
            ->select('shop_order.id', 'shop_order.discount_amount', 'shop_order.discount', 'shop_order.discount_percentage', 
            'mup.new_price', 'mup.profit', 'shop_order.branch_stock_transaction_id', 'shop_order.shop_order_price', 'shop_order.shop_order_profit', 'shop_order.shop_order_quantity', 'shop_order.shop_transaction_id',
             'shop_order.shop_order_total_price', 'mup.id as mark_up_product_id',
             'products.product_name', 'products.variation', 'products.id as product_id', 'products.stock', 'products.sale_price', 'products.stock_pc',
              'mup.business_type', 'mup.id as mark_up_product_id')    
            ->selectRaw("(CASE WHEN (mup.business_type = 'WHOLESALE') THEN products.packaging ELSE products.variation END) as unit")    
            ->where('shop_order.id', $id)
            ->first();
            return response()->json($data);   
    }

       public function fetchShopOrderDTO($id)
    {
        $data = DB::table('shop_order')
            ->join('mark_up_product as mup', 'mup.id', '=', 'shop_order.mark_up_product_id')
            ->join('products', 'products.id', '=', 'mup.product_id')
            ->select('shop_order.id', 'shop_order.shop_order_price',  'shop_order.shop_order_quantity', 'shop_order.shop_transaction_id',
             'shop_order.shop_order_total_price', 'products.product_name', 'products.id as product_id', 'products.quantity',
             'products.weight',  'products.variation', 'products.packaging',  'mup.id as mark_up_product_id', 'mup.business_type',
             'shop_order.discount_percentage',  'shop_order.discount' , 'shop_order.discount_amount' , 'shop_order.fixed_price')  
             ->selectRaw("(CASE WHEN (mup.business_type = 'WHOLESALE') THEN products.packaging ELSE products.variation END) as unit")    
            ->where('shop_order.shop_transaction_id', $id)
            ->get();

            $shopOrderTransaction = ShopOrderTransaction::find($id);    
            $response = [
              'shopOrderList'=> $data,
              'shopOrderTransaction'=> $shopOrderTransaction  
            ];      
            return response()->json($response);   
    }   

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        try {

            $this->validate($request, [
                'shop_transaction_id' => 'required'
            ]);
            $markUp = MarkUpProduct::find($request->input('mark_up_product_id'));
            $productInventory = Product::find($request->input('product_id'));

            $markUpInventory = MarkUpProduct::join('products as p', 'mark_up_product.product_id', '=', 'p.id')
            ->select('mark_up_product.*', 'p.product_name', 'p.stock', 'p.stock_pc', 'p.sale_price')
            ->where('mark_up_product.id', $request->input('mark_up_product_id'))
            ->first();

            if (!$markUpInventory) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Mark up product not found');

                return response()->json([
                    'code' => 400,
                    'message' => 'Mark up product not found'
                ], 400);
            }

            if (!$productInventory) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Product not found');

                return response()->json([
                    'code' => 400,
                    'message' => 'Product not found'
                ], 400);
            }

            $shopData = ShopOrder::where('mark_up_product_id', $request->input('mark_up_product_id'))
                ->where('shop_transaction_id', $request->input('shop_transaction_id'))
                ->first();

            // validation
            if ($shopData) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Product already added to Cart');

                return response()->json([
                    'code' => 409,
                    'message' => 'Product already added to Cart'
                ], 409);
            }

            if ($markUpInventory->business_type === 'WHOLESALE') {
                $stockInventory = $markUpInventory->stock;
            } else {
                $stockInventory = $markUpInventory->stock_pc;
            }

            if ($stockInventory < $request->input('shop_order_quantity')) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Insufficient stock available. Current stock: '
                    . $stockInventory
                    . ' (' . $markUpInventory->business_type . ')');

                return response()->json([
                    'code' => 409,
                    'message' => 'Insufficient stock available. Current stock: '
                        . $stockInventory
                        . ' (' . $markUpInventory->business_type . ')',
                ], 409);
            }

            if ($markUpInventory->price != 0 && $request->input('shop_order_price') < $markUpInventory->price && $markUpInventory->sale_price < 1) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Price cannot be lower than capital.');

                return response()->json([
                    'code' => 409,
                    'message' => 'Price cannot be lower than capital.'
                ], 409);
            }


            $shopOrder = new ShopOrder;
            $shopOrder->shop_transaction_id = $request->input('shop_transaction_id');
            $shopOrder->branch_stock_transaction_id = $request->input('branch_stock_transaction_id');
            $shopOrder->mark_up_product_id = $request->input('mark_up_product_id');
            $shopOrder->product_id = $request->input('product_id');
            $shopOrder->shop_order_quantity = $request->input('shop_order_quantity');
            $shopOrder->shop_order_price = $request->input('shop_order_price');
            $shopOrder->shop_order_total_price = $request->input('shop_order_total_price');

            if ($request->input('shop_order_profit') > 0) {
                $shopOrder->shop_order_profit = $request->input('shop_order_profit');
            } else {
                $shopOrder->shop_order_profit = 0;
            }

            $shopOrder->discount_percentage = $request->input('discount_percentage');
            $shopOrder->discount = $request->input('discount');
            $shopOrder->discount_amount = $request->input('discount_amount');
            $shopOrder->fixed_price = $request->input('fixed_price');

            $shopOrder->save();

            /*
            |--------------------------------------------------------------------------
            | DISCOUNT
            |--------------------------------------------------------------------------
            */
            if ($request->input('shop_order_price') < $request->input('fixed_price')) {

                $discount = new Discount;
                $discount->shop_order_id = $shopOrder->id;

                if (Schema::hasColumn('discount', 'discount_amount')) {
                    $discount->discount_amount =
                        $request->input('discount_amount') *
                        $request->input('shop_order_quantity');
                }

                if ($request->input('shop_order_profit') < 1) {
                    $discount->loss_amount = $request->input('shop_order_profit');
                } elseif (Schema::hasColumn('discount', 'loss_amount')) {
                    $discount->loss_amount = 0;
                }

                if (Schema::hasColumn('discount', 'date')) {
                    $discount->date = Carbon::now('GMT+8')->format('Y-m-d');
                }

                $discount->status = 0;
                $discount->save();
            }

            /*
            |--------------------------------------------------------------------------
            | COMPUTE TOTALS
            |--------------------------------------------------------------------------
            */
            $data = DB::table('shop_order')
                ->select(
                    DB::raw('SUM(shop_order_profit) as shop_order_total_profit'),
                    DB::raw('SUM(shop_order_quantity) as shop_order_transaction_total_quantity'),
                    DB::raw('SUM(shop_order_total_price) as shop_order_transaction_total_price')
                )
                ->where('shop_order.shop_transaction_id', $request->input('shop_transaction_id'))
                ->first();

            $shopOrderTransaction = ShopOrderTransaction::find(
                $request->input('shop_transaction_id')
            );

            if (!$shopOrderTransaction) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Shop Order Transaction not found');

                return response()->json([
                    'status' => 400,
                    'message' => 'Shop Order Transaction not found'
                ], 400);
            }

            $shopOrderTransaction->shop_order_transaction_total_quantity =
                $data->shop_order_transaction_total_quantity;

            $shopOrderTransaction->shop_order_transaction_total_price =
                $data->shop_order_transaction_total_price;

            $shopOrderTransaction->profit =
                $data->shop_order_total_profit;

            $shopOrderTransaction->status = 2;
            $shopOrderTransaction->save();

            /*
            |--------------------------------------------------------------------------
            | REDUCED STOCK
            |--------------------------------------------------------------------------
            */
            $reducedStock = new ReducedStock;
            $reducedStock->shop_order_id = $shopOrder->id;
            $reducedStock->mark_up_product_id = $request->input('mark_up_product_id');
            $reducedStock->reduced_stock = $request->input('shop_order_quantity');
            $reducedStock->reduced_stock_by_shop_id = $shopOrderTransaction->shop_id;
            $reducedStock->save();

            /*
            |--------------------------------------------------------------------------
            | PRODUCT STOCK
            |--------------------------------------------------------------------------
            */
            $product = Product::find($request->input('product_id'));

            if (!$product) {
                $this->storeAuditTrailMessage($request, 'Shop Order Store API', 'validation_error', 'Product not found');

                return response()->json([
                    'status' => 400,
                    'message' => 'Product not found'
                ], 400);
            }

            if ($markUpInventory->business_type === 'WHOLESALE') {

                $product->stock =
                    ($product->stock - $request->input('shop_order_quantity'));

                if ($product->quantity > 1) {

                    $wsMultiplier =
                        $request->input('shop_order_quantity') *
                        $product->quantity;

                    $product->stock_pc =
                        $product->stock_pc - $wsMultiplier;
                }

                $product->save();

            } else {

                $newStock =
                    $product->stock_pc - $request->input('shop_order_quantity');

                $product->stock_pc = $newStock;

                $product->stock = floor(
                    (int)($product->stock_pc / $product->quantity)
                );

                $product->save();
            }

            $shouldSendEmail = false;
            $subject = '';
            $html = '';

            /*
            |--------------------------------------------------------------------------
            | CHECK OUT OF STOCK FIRST
            |--------------------------------------------------------------------------
            */

            if ($product->quantity == 1 && $product->stock == 0) {

                $shouldSendEmail = true;
                $subject = 'Out of Stock';
                $html = 'no_stock';

            } elseif ($product->quantity > 1 && $product->stock_pc == 0) {

                $shouldSendEmail = true;
                $subject = 'Out of Stock';
                $html = 'no_stock';

            } else {

                /*
                |--------------------------------------------------------------------------
                | CHECK STOCK WARNING ONLY IF NOT OUT OF STOCK
                |--------------------------------------------------------------------------
                */

                // COMMENT OUT STOCK WARNING
                // if ($product->stock_warning_type === 'WHOLESALE') {

                //     if ($product->stock < $product->stock_warning) {
                //         $shouldSendEmail = true;
                //         $subject = 'Stock Warning';
                //         $html = 'stock_warning';
                //     }

                // } elseif ($product->stock_warning_type === 'RETAIL') {

                //     if ($product->stock_pc < $product->stock_warning) {
                //         $shouldSendEmail = true;
                //         $subject = 'Stock Warning';
                //         $html = 'stock_warning';
                //     }
                // }
            }

            // if ($shouldSendEmail) {

            //     $emails = DB::table('email')
            //         ->where('status', 1)
            //         ->pluck('email')
            //         ->toArray();

            //     $request->mergeIfMissing([
            //         'product_name' => $product->product_name,
            //         'price' => $product->price,
            //         'weight' => $product->weight,
            //         'quantity' => $product->quantity,
            //         'variation' => $product->variation,
            //         'stock_warning' => $product->stock_warning,
            //         'stock_warning_type' => $product->stock_warning_type,
            //         'stock_v2' => $product->stock,
            //         'stock_pc_v2' => $product->stock_pc,
            //         'email_date' => Carbon::now('GMT+8'),
            //         'emails' => $emails
            //     ]);

            //     $pendingOrders = $html === 'no_stock'
            //         ? app(\App\Services\PendingSupplierOrderService::class)->forProduct($product->id)
            //         : collect();

            //     Mail::send($html, ['params' => $request, 'pendingOrders' => $pendingOrders], function ($m) use ($emails, $subject) {
            //         $m->from(env('MAIL_FROM_ADDRESS'), env('SHOP_NAME'));
            //         $m->to($emails)->subject($subject);
            //     });

            //     if ($html === 'no_stock') {
            //         $outOfStockHistory = new OutOfStockHistory;
            //         $outOfStockHistory->product_id = $request->input('product_id');
            //         $outOfStockHistory->save();
            //     }
            // }
            /*
            |--------------------------------------------------------------------------
            | SUCCESS RESPONSE
            |--------------------------------------------------------------------------
            */
            return response()->json([
                'code' => 200,
                'message' => 'Successfully Added to Cart',
                'shouldSendEmail' => $shouldSendEmail
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {

            $this->storeAuditTrail($request, $e, 'Shop Order Store API', 'validation_exception');

            return response()->json([
                'code' => 400,
                'message' => 'Validation Error',
                'errors' => $e->errors()
            ], 400);

        } catch (\Exception $e) {

            $this->storeAuditTrail($request, $e, 'Shop Order Store API', 'exception');

            return response()->json([
                'code' => 500,
                'message' => $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    private function storeAuditTrail(Request $request, \Throwable $exception, $action, $eventType)
    {
        try {
            DB::table('audit_trail')->insert([
                'module' => 'Shop Order',
                'action' => $action,
                'event_type' => $eventType,
                'request_method' => $request->method(),
                'endpoint' => $request->fullUrl(),
                'user_id' => optional($request->user())->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_payload' => json_encode($request->all()),
                'request_headers' => json_encode($request->headers->all()),
                'exception_class' => get_class($exception),
                'exception_message' => $exception->getMessage(),
                'exception_file' => $exception->getFile(),
                'exception_line' => $exception->getLine(),
                'stack_trace' => $exception->getTraceAsString(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $auditException) {
            Log::error('Failed to store shop order audit trail', [
                'error' => $auditException->getMessage(),
                'original_error' => $exception->getMessage(),
            ]);
        }
    }

    private function storeAuditTrailMessage(Request $request, $action, $eventType, $message)
    {
        try {
            DB::table('audit_trail')->insert([
                'module' => 'Shop Order',
                'action' => $action,
                'event_type' => $eventType,
                'request_method' => $request->method(),
                'endpoint' => $request->fullUrl(),
                'user_id' => optional($request->user())->id,
                'ip_address' => $request->ip(),
                'user_agent' => $request->userAgent(),
                'request_payload' => json_encode($request->all()),
                'request_headers' => json_encode($request->headers->all()),
                'exception_message' => $message,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $auditException) {
            Log::error('Failed to store shop order validation audit trail', [
                'error' => $auditException->getMessage(),
                'message' => $message,
            ]);
        }
    }

    /**
     * Display the specified resource.
     *
     * @param  \App\Models\ShopOrder  $shopOrder
     * @return \Illuminate\Http\Response
     */
    public function show(ShopOrder $shopOrder)
    {
        $shopOrder = ShopOrder::find($shopOrder->id);
        return  response()->json($shopOrder);
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  \App\Models\ShopOrder  $shopOrder
     * @return \Illuminate\Http\Response
     */
    public function edit(ShopOrder $shopOrder)
    {
        $reducedStock = ShopOrder::find($shopOrder->id);
        return  response()->json($shopOrder);
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\ShopOrder  $shopOrder
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, ShopOrder $shopOrder)
    {
        try {
        $this->validate($request, [
            'shop_transaction_id' => 'required',
            'mark_up_product_id' => 'required',
            'product_id' => 'required',
            'shop_order_quantity' => 'required',
            'shop_order_price' => 'required',
            'shop_order_total_price' => 'required',
            'fixed_price' => 'required',
        ]);

        $shopOrder = ShopOrder::find($shopOrder->id);
        if (!$shopOrder) {
            $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Shop order not found');

            return response()->json([
                'code' => 400,
                'message' => 'Shop order not found'
            ], 400);
        }

        $product = Product::find($request->input('product_id'));

        if (!$product) {
            $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Product not found');

            return response()->json([
                'code' => 400,
                'message' => 'Product not found'
            ], 400);
        }

        $markUpInventory = MarkUpProduct::join('products as p', 'mark_up_product.product_id', '=', 'p.id')
            ->select('mark_up_product.*', 'p.product_name', 'p.stock', 'p.stock_pc', 'p.sale_price')
            ->where('mark_up_product.id', $request->input('mark_up_product_id'))
            ->first();

        if (!$markUpInventory) {
            $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Mark up product not found');

            return response()->json([
                'code' => 400,
                'message' => 'Mark up product not found'
            ], 400);
        }

        $shopOrderTransaction = ShopOrderTransaction::find($request->input('shop_transaction_id'));

        if (!$shopOrderTransaction) {
            $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Shop Order Transaction not found');

            return response()->json([
                'code' => 400,
                'message' => 'Shop Order Transaction not found'
            ], 400);
        }

        $duplicateShopOrder = ShopOrder::where('mark_up_product_id', $request->input('mark_up_product_id'))
            ->where('shop_transaction_id', $request->input('shop_transaction_id'))
            ->where('id', '!=', $shopOrder->id)
            ->first();

        if ($duplicateShopOrder) {
            $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Product already added to Cart');

            return response()->json([
                'code' => 409,
                'message' => 'Product already added to Cart'
            ], 409);
        }

        if ($markUpInventory->price != 0 && $request->input('shop_order_price') < $markUpInventory->price && $markUpInventory->sale_price < 1) {
            $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Price cannot be lower than capital.');

            return response()->json([
                'code' => 409,
                'message' => 'Price cannot be lower than capital.'
            ], 409);
        }
        
        $newStocks = ($shopOrder->shop_order_quantity - $request->input('shop_order_quantity'));
        $newStocks_pc = 0;
        $currentStock = 0;
         

        if ($markUpInventory->business_type === 'WHOLESALE') {
           $currentStock = $product->stock;
           $newStocks_pc = ($shopOrder->shop_order_quantity * $product->weight) - ($request->input('shop_order_quantity') * $product->weight);
        } else {
          $currentStock = $product->stock_pc;
          $newStocks_pc =  $product->stock_pc - ($request->input('shop_order_quantity') - $shopOrder->shop_order_quantity);
        }
       
        if ($request->input('shop_order_quantity') > $currentStock) {
          $this->storeAuditTrailMessage($request, 'Shop Order Update API', 'validation_error', 'Product is greater than Stock');

          $response = [
            'id' => $request->input('product_id'),
            'stock' => $product->stock,
            'code' => 400,
            'message' => "Product is greater than Stock"
          ];
        } else {
         $shopOrderQuantity =  $shopOrder->shop_order_quantity;

          $shopOrder->product_id = $request->input('product_id');
          $shopOrder->shop_order_quantity = $request->input('shop_order_quantity');
          


       //
       if ($request->input('shop_order_profit') > 0) {
           $shopOrder->shop_order_profit = $request->input('shop_order_profit');
          } else { // no profit
           $shopOrder->shop_order_profit = 0;
       }
        $shopOrder->discount_percentage = $request->input('discount_percentage');
        $shopOrder->discount = $request->input('discount');
        $shopOrder->discount_amount = $request->input('discount_amount');
        $shopOrder->fixed_price = $request->input('fixed_price');;
        $shopOrder->discount = '';
        $shopOrder->discount_amount = 0;




        
         DB::table('discount')->where('shop_order_id', $shopOrder->id)->delete();
        if ($request->input('shop_order_price') <  $request->input('fixed_price')) { 
          $shopOrder->discount_amount = $request->input('discount_amount');
          $shopOrder->discount = $request->input('discount');

           $discount = new Discount;
           $discount->shop_order_id = $shopOrder->id;
           if (Schema::hasColumn('discount', 'discount_amount')) {
             $discount->discount_amount = $request->input('discount_amount') * $request->input('shop_order_quantity');
           }
           if ($request->input('shop_order_profit') < 1) {
             $discount->loss_amount = $request->input('shop_order_profit') * $request->input('shop_order_quantity');
           } elseif (Schema::hasColumn('discount', 'loss_amount')) {
             $discount->loss_amount = 0;
           }
           if (Schema::hasColumn('discount', 'date')) {
             $discount->date = Carbon::now('GMT+8')->format('Y-m-d');
           }
           $discount->status = 0;
           $discount->save();
       }
       //
          $shopOrder->shop_order_price = $request->input('shop_order_price'); 
          $shopOrder->shop_order_total_price = $request->input('shop_order_total_price');
          $shopOrder->save();

          $data = DB::table('shop_order')
            ->select(DB::raw('SUM(shop_order_profit) as shop_order_total_profit'), DB::raw('SUM(shop_order_quantity) as shop_order_transaction_total_quantity'), DB::raw('SUM(shop_order_total_price) as shop_order_transaction_total_price'))    
            ->where('shop_order.shop_transaction_id', $request->input('shop_transaction_id'))
            ->first();
          
          

          $shopOrderTransaction->shop_order_transaction_total_quantity = $data->shop_order_transaction_total_quantity;
          $shopOrderTransaction->shop_order_transaction_total_price = $data->shop_order_transaction_total_price;
          $shopOrderTransaction->profit = $data->shop_order_total_profit;
          $shopOrderTransaction->status = 2;
          $shopOrderTransaction->save();

          $reducedStock = new ReducedStock;
          $reducedStock->shop_order_id = $shopOrder->id;
          $reducedStock->mark_up_product_id = $request->input('mark_up_product_id');
          $reducedStock->reduced_stock = $request->input('shop_order_quantity');
          $reducedStock->reduced_stock_by_shop_id = $shopOrderTransaction->shop_id;
          $reducedStock->save();

          // $branchStockTransaction = BranchStockTransaction::find($request->input('branch_stock_transaction_id'));
          // $branchStockTransaction->branch_stock_transaction = ($branchStockTransaction->branch_stock_transaction - $request->input('shop_order_quantity'));
          // $branchStockTransaction->save();

        
        if ($markUpInventory->business_type === 'WHOLESALE') {
           $product->stock = ($product->stock + $newStocks);
           if ($product->quantity > 1) {
              $product->stock_pc =  $product->stock_pc + ($product->quantity * $newStocks);
          }   
          
        } else {
          if ($product->stock_pc != null) {
            $stock_pc = ($product->stock_pc + $shopOrderQuantity) - $request->input('shop_order_quantity');
            $retailStock = floor((int)($shopOrderQuantity / $product->weight) + $product->stock);   
            $stock = $retailStock - floor((int)($request->input('shop_order_quantity') / $product->weight)); 
            //
            $product->stock_pc = $stock_pc;
            $product->stock = floor((int)($product->stock_pc / $product->quantity));
          } 
        }  

                // delete mode of payment
        DB::table('mode_of_payment')->where('shop_order_transaction_id', $shopOrderTransaction->id)->delete();

          $product->save();
          

            $response = [
              'id' => $request->input('product_id'),
              'stock' => $shopOrder,
              'code' => 200,
              'message' => "Successfully Added"
          ];
      }
      return  response()->json($response);
        } catch (\Illuminate\Validation\ValidationException $e) {

            $this->storeAuditTrail($request, $e, 'Shop Order Update API', 'validation_exception');

            return response()->json([
                'code' => 400,
                'message' => 'Validation Error',
                'errors' => $e->errors()
            ], 400);

        } catch (\Exception $e) {

            $this->storeAuditTrail($request, $e, 'Shop Order Update API', 'exception');

            return response()->json([
                'code' => 500,
                'message' => $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  \App\Models\ShopOrder  $shopOrder
     * @return \Illuminate\Http\Response
     */
    public function destroy(Request $request, ShopOrder $shopOrder)
    {
        try {
  
        DB::table('discount')->where('shop_order_id', $shopOrder->id)->delete();

        $shopOrderDelete = ShopOrder::find($shopOrder->id);
        $shopOrderDelete->delete();
   
        
        
        $data = DB::table('shop_order')
            ->select(DB::raw('SUM(shop_order_profit) as shop_order_total_profit'), DB::raw('SUM(shop_order_quantity) as shop_order_transaction_total_quantity'), DB::raw('SUM(shop_order_total_price) as shop_order_transaction_total_price'))    
            ->where('shop_order.shop_transaction_id', $shopOrder->shop_transaction_id)
            ->first();

         if ($data->shop_order_transaction_total_price == null) {
          $shopOrderTransaction = ShopOrderTransaction::find($shopOrder->shop_transaction_id);
          $shopOrderTransaction->shop_order_transaction_total_quantity = 0;
          $shopOrderTransaction->shop_order_transaction_total_price = 0;
          $shopOrderTransaction->profit = $data->shop_order_total_profit;
          $shopOrderTransaction->status = 2;
          $shopOrderTransaction->save();    
         } else {
          $shopOrderTransaction = ShopOrderTransaction::find($shopOrder->shop_transaction_id);
          $shopOrderTransaction->shop_order_transaction_total_quantity = $data->shop_order_transaction_total_quantity;
          $shopOrderTransaction->shop_order_transaction_total_price = $data->shop_order_transaction_total_price;
          $shopOrderTransaction->profit = $data->shop_order_total_profit;
          $shopOrderTransaction->status = 2;
          $shopOrderTransaction->save();           
         }
          

        $reduced_stock_id = DB::table('reduced_stock')
          ->join('mark_up_product as mup', 'mup.id', '=', 'reduced_stock.mark_up_product_id')
          ->select('reduced_stock.id', 'mup.business_type', 'mup.id', 'reduced_stock.id')    
          ->where('reduced_stock.shop_order_id', $shopOrder->id)
          ->first();
        $reducedStock = ReducedStock::find($reduced_stock_id->id);
       

        // $branchStockTransaction = BranchStockTransaction::find($shopOrder->branch_stock_transaction_id);
        // $branchStockTransaction->branch_stock_transaction = ($branchStockTransaction->branch_stock_transaction + $shopOrder->shop_order_quantity);
        // $branchStockTransaction->save();

        // $product = Product::find($shopOrder->product_id);
        // $product->stock = ($product->stock + $shopOrder->shop_order_quantity);
        // $product->save();

         $product = Product::find($shopOrder->product_id);
        if ($reduced_stock_id->business_type === 'WHOLESALE') {
          $product->stock = ($product->stock + $shopOrder->shop_order_quantity);
           if ($product->quantity > 1) {
             $product->stock_pc = $product->stock_pc + ($product->quantity * $shopOrder->shop_order_quantity);
           }
          $product->save();
        } else {
          $newStock = $product->stock_pc + $shopOrder->shop_order_quantity;
          $product->stock_pc = $newStock;
          $product->stock = floor((int)($newStock / $product->quantity));
          $product->save();
        }
         $reducedStock->delete();


        // delete mode of payment
        DB::table('mode_of_payment')->where('shop_order_transaction_id', $shopOrderTransaction->id)->delete();

        
        $response = [
              'message' => "Successfully Added",
              '$shopOrder' => $shopOrder
          ];
        return  response()->json($response);
        // return response()->json($reduced_stock_id);
        } catch (\Exception $e) {

            $this->storeAuditTrail($request, $e, 'Order Customer Delete API', 'exception');

            return response()->json([
                'code' => 500,
                'message' => $e->getMessage(),
                'error' => $e->getMessage()
            ], 500);
        }
    }

    
}
