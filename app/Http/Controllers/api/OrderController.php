<?php

namespace App\Http\Controllers\api;

use App\Models\Order;
use App\Models\Product;
use App\Models\Customer;
use App\Models\Voucher;
use App\Enum\HttpResponse;
use App\Models\OrderDetail;
use Illuminate\Http\Request;
use App\Models\PaymentMethod;
use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Repositories\BaseRepository;
use App\Http\Requests\FirstOrderRequest;
use App\Http\Requests\RedeemVoucherRequest;
use App\Http\Requests\RepeatOrderRequest;
use App\Models\CustomerAddress;
use App\Models\DeliveryMethod;
use App\Models\OrderHead;
use App\Models\ProductPackage;
use App\Models\StockProduct;
use App\Services\UniqueCodeService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class OrderController extends Controller
{
  protected $baseRepository;

  public function __construct(Order $order)
  {
    $this->baseRepository = new BaseRepository($order);
  }

  private function generateOrderNumber($branchId)
  {
    $year = Carbon::now()->format('y');
    $month = Carbon::now()->format('m');
    $branch_code = str_pad($branchId, 3, '0', STR_PAD_LEFT);

    $last_order = Order::withTrashed()
      ->whereYear('created_at', Carbon::now()->year)
      ->whereMonth('created_at', Carbon::now()->month)
      ->where('orderno', 'LIKE', "ORD-{$year}{$month}{$branch_code}%")
      ->max(DB::raw("SUBSTRING(orderno, -3)"));

    $next_order_num = $last_order ? (int)$last_order + 1 : 1;
    $order_num = str_pad($next_order_num, 3, '0', STR_PAD_LEFT);

    return "ORD-{$year}{$month}{$branch_code}{$order_num}";
  }


  public function redeem_voucher(RedeemVoucherRequest $request)
  {
    $countvoucher = 0;
    $voucher = Voucher::with('package')->Where('kode', '=', $request->kode)
      ->Where('customer', '=', null)
      ->Where('started_at', '<=', date("Y-m-d"))
      ->Where('expired_at', '>=', date("Y-m-d"))
      ->Where('usable', '=', 'once')
      ->Where('fl_used', '=', 0)
      ->count();
    $countvoucher = $voucher;
    if ($voucher == 0) {
      $voucher = Voucher::with('package')->Where('kode', '=', $request->kode)
        ->Where('started_at', '<=', date("Y-m-d"))
        ->Where('expired_at', '>=', date("Y-m-d"))
        ->Where('usable', '=', 'repeatly')
        ->count();
      $countvoucher = $voucher;
    }
    if ($countvoucher == 0) {
      return response()->json(['status' => 400, 'messages' => 'Voucher code is Invalid !']);
    } else {
      $voucher = Voucher::with('package')->Where('kode', $request->kode)->first();
      return response()->json(['status' => 200, 'voucher' => $voucher, 'messages' => 'Voucher code is valid, please choose one of our products !']);
    }
  }


  public function index(Request $request)
  {
    $data = Order::select('id', 'uuid', 'orderno', 'order_method', 'status_method', 'address_id', 'address', 'status', 'grand_total', 'total_bill', 'payment_method', 'payment_date', 'payment_proof', 'branch', 'customer', 'created_by', 'request_delete_at', 'created_at', 'delivery_date', 'delivery_method', 'delivery_price', 'delivered_time', 'split_box')
      ->with([
        'orderPackage:id,order_id,product_package,voucher,delivery_date,customer,address_id,address,order_type',
        'orderPackage.productPackages:id,uuid,name,image,price',
        'orderPackage.orderDetails:id,product,order_head_id,qty,price,total',
        'orderPackage.orderDetails.product:id,uuid,name,potongan,description,catatan,image,price',
        'payment_method:id,name',
        'deliveryMethod:id,name',
        'customer:id,name,phone,email,gender,dob',
        'customerAddress:id,name,phone,province_id,city_id,district_id,village_id',
        'customerAddress.province:id,name',
        'customerAddress.city:id,name',
        'customerAddress.district:id,name',
        'customerAddress.village:id,name',
        'branch:id,name',
        'created_by:id,name,image',
      ])
      ->when($request->order_type, function ($query) use ($request) {
        $query->where('order_type', $request->order_type);
      })
      ->when($request->status, function ($query) use ($request) {
        $query->where('status', $request->status);
      })
      ->when($request->status_method, function ($query) use ($request) {
        $query->where('status_method', $request->status_method);
      })
      ->when($request->payment_method, function ($query) use ($request) {
        $query->whereRelation('payment_method', 'uuid', $request->payment_method);
      })
      ->when($request->branch, function ($query) use ($request) {
        $query->whereRelation('branch', 'uuid', $request->branch);
      })
      ->when($request->search, function ($query) use ($request) {
        $query->where('orderno', 'LIKE', '%' . $request->search . '%')
          ->orWhereRelation('customer', 'name', 'LIKE', '%' . $request->search . '%')
          ->orWhereRelation('customer', 'email', 'LIKE', '%' . $request->search . '%')
          ->orWhereRelation('customer', 'phone', 'LIKE', '%' . $request->search . '%');
      })
      ->when($request->date, function ($query) use ($request) {
        $query->whereDate('created_at', $request->date);
      })
      ->when($request->end_date, function ($query) use ($request) {
        $query->whereDate('created_at', '<=', $request->end_date);
      })
      ->when($request->start_date, function ($query) use ($request) {
        $query->whereDate('created_at', '>=', $request->start_date);
      })
      ->when(Auth::user()->hasRole('Admin'), function ($query) {
        $query->where('branch', Auth::user()->branch);
      })
      ->when(Auth::user()->hasRole('Sales'), function ($query) {
        $query->where('created_by', Auth::user()->id);
      })
      ->when(Auth::user()->hasRole('Super Admin'), function ($query) {
        $query->withTrashed();
      })
      ->latest()
      ->paginate($request->per_page ?? 10);

    return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
      ->withData($data)
      ->withHttpCode(HttpResponse::HTTP_OK)
      ->withMessage("Get Order Successfully")
      ->build();
  }

  public function firstOrder(FirstOrderRequest $request)
  {
    DB::beginTransaction();

    try {
      $paymentMethod = PaymentMethod::select('id')->where('uuid', $request->payment_method)->first();
      $deliveryMethod = DeliveryMethod::select('id', 'delivery_type', 'price')->where('uuid', $request->delivery['method'])->first();
      $customer = $request->customer ? Customer::where('uuid', $request->customer)->first() : null;

      $totalQty = collect($request->order_package)
        ->flatMap(fn($package) => $package['products'])
        ->sum('qty');

      $grandTotal = 0;
      $orderNo = $this->generateOrderNumber(Auth::user()->branch);
      $orderData = [
        'order_method' => 'sales_order',
        'status_method' => 'first_order',
        'order_type' => $request->order_type,
        'orderno' => $orderNo,
        'qty' => $totalQty,
        'payment_method' => $paymentMethod->id,
        'delivery_method' => $deliveryMethod->id,
        'split_box' => $request->split_box,
        'delivered_time' => $request->delivered_time,
        'delivery_date' => $request->delivery['date'],
        'delivery_price' => $request->delivery['price'],
        'customer' => $customer ? $customer->id : null,
        'branch' => Auth::user()->branch,
        'created_by' => Auth::user()->id,
      ];

      $order = Order::create($orderData);

      foreach ($request->order_package as $package) {
        $productPackage = ProductPackage::where('uuid', $package['product_package'])->first();
        $packageQty = count($package['products']);
        $packageLimit = $productPackage->qty;

        if ($packageQty < $packageLimit) {
          DB::rollBack();
          return ResponseBuilder::asError(HttpResponse::HTTP_BAD_REQUEST)
            ->withMessage("Jumlah produk dalam paket tidak boleh kurang dari {$packageLimit}")
            ->withHttpCode(HttpResponse::HTTP_BAD_REQUEST)
            ->build();
        }

        $packageTotal = 0;

        if ($productPackage->id == 1) {
          $hasSpecialPackages = false;
          $hasNoSpecialPackages = false;

          $specialPackageCount = 0;
          foreach ($request->order_package as $checkPackage) {
            $checkProductPackage = ProductPackage::where('uuid', $checkPackage['product_package'])->first();
            if ($checkProductPackage->id == 1) {
              $specialPackageCount++;
            } else {
              $hasNoSpecialPackages = true;
            }
          }

          if ($specialPackageCount > 1) {
            $hasSpecialPackages = true;
          }

          if (
            ($productPackage->qty > 1 && $productPackage->price_adt > 0) ||
            $hasNoSpecialPackages ||
            $hasSpecialPackages
          ) {
            $packageTotal = $productPackage->price_adt;
          } else {
            $packageTotal = $productPackage->price;
          }
        } else {
          $packageTotal = $productPackage->price;
        }

        $additionalItemsTotal = 0;
        if ($packageQty > $packageLimit) {
          $additionalItems = array_slice($package['products'], $packageLimit);
          foreach ($additionalItems as $additionalItem) {
            $additionalProduct = Product::where('uuid', $additionalItem['uuid'])->first();
            if ($additionalProduct) {
              $additionalItemsTotal += $additionalProduct->price * $additionalItem['qty'];
            }
          }
        }

        if ($productPackage->additional_price == 0) {
          $packageTotal += $additionalItemsTotal;
        } else {
          $packageTotal;
        }
        $grandTotal += $packageTotal;

        $orderHead = OrderHead::create([
          'order_id' => $order->id,
          'orderno' => $orderNo,
          'order_type' => $order->order_type,
          'customer' => $customer ? $customer->id : null,
          'product_package' => $productPackage->id,
          'delivery_date' => $order->delivery_date,
          'split_box' => $order->split_box,
          'delivered_time' => $order->delivered_time,
          'branch' => Auth::user()->branch,
          'created_by' => Auth::user()->id,
        ]);

        foreach ($package['products'] as $productDetail) {
          $product = Product::where('uuid', $productDetail['uuid'])->first();

          if ($request->order_type == 'ready_stock') {
            $excludedUuids = [
              'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
              'b555ae0e-e097-49ff-8965-4d8d1063306c',
              '60071925-5b56-49fb-9891-4120ffbdabff',
              '38c49722-3d34-4eab-b4c9-9f01d991555d',
              '6297e9f7-24f3-4dab-b884-5b51b87f3778'
            ];
            if (
              $productDetail['uuid'] === '857ebf56-e185-454a-870d-c4de07523aab' ||
              !in_array($productDetail['uuid'], $excludedUuids)
            ) {
              $stockProduct = StockProduct::where('branch_id', Auth::user()->branch)
                ->where('product_id', $product->id)
                ->first();

              if (!$stockProduct || $stockProduct->qty < $productDetail['qty']) {
                DB::rollBack();
                return ResponseBuilder::asError(HttpResponse::HTTP_BAD_REQUEST)
                  ->withMessage("Stok tidak mencukupi untuk produk {$product->name}")
                  ->withHttpCode(HttpResponse::HTTP_BAD_REQUEST)
                  ->build();
              }

              $stockProduct->qty -= $productDetail['qty'];
              $stockProduct->save();

              // Penyesuaian auto stock
              if ($productDetail['uuid'] === '857ebf56-e185-454a-870d-c4de07523aab') {
                $adjustment = $productDetail['qty'];
                $relatedProductUuids = [
                  'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
                  'b555ae0e-e097-49ff-8965-4d8d1063306c',
                  '60071925-5b56-49fb-9891-4120ffbdabff',
                  '38c49722-3d34-4eab-b4c9-9f01d991555d',
                  '6297e9f7-24f3-4dab-b884-5b51b87f3778',
                ];

                foreach ($relatedProductUuids as $relatedUuid) {
                  $relatedProduct = Product::where('uuid', $relatedUuid)->first();
                  if (!$relatedProduct)
                    continue;

                  $calculated = ($adjustment * 6) / 6 / 5;
                  $autoAdjustmentQty = ceil($calculated);

                  if ($relatedUuid === '60071925-5b56-49fb-9891-4120ffbdabff') {
                    $autoAdjustmentQty *= 2;
                  }

                  $relatedStock = StockProduct::firstOrNew([
                    'branch_id' => Auth::user()->branch,
                    'product_id' => $relatedProduct->id
                  ]);

                  $relatedStock->qty = $autoAdjustmentQty;
                  $relatedStock->save();
                }
              }
            }
          }

          OrderDetail::create([
            'order_head_id' => $orderHead->id,
            'orderno' => $orderNo,
            'tanggal' => $order->delivery_date,
            'product' => $product->id,
            'branch' => Auth::user()->branch,
            'created_by' => Auth::user()->id,
            'price' => $product->price,
            'total' => $productDetail['qty'] * $product->price,
            'qty' => $productDetail['qty'],
            'delivery_date' => $order->delivery_date,
            'request' => $productDetail['request'] ?? ''
          ]);
        }
      }

      $totalProductPrice = collect($request->order_package)
        ->flatMap(fn($package) => $package['products'])
        ->sum(function ($productDetail) {
          $product = Product::where('uuid', $productDetail['uuid'])->first();
          return $product ? ($product->price * $productDetail['qty']) : 0;
        });

      $order->total_product_price = $totalProductPrice;

      $uniqueCode = UniqueCodeService::generate($paymentMethod->id);
      $grandTotalWithoutCode = floor($grandTotal / 1000) * 1000;
      $totGrandTotal = $grandTotalWithoutCode + $uniqueCode;
      // $totGrandTotal = $grandTotalWithoutCode;

      $deliveryFee = (float) $request->delivery['price'];
      $order->unique_code = $uniqueCode;
      $order->grand_total = $totGrandTotal + $deliveryFee;

      if ($deliveryMethod->delivery_type == 'private_courier') {
        $order->total_bill = $totGrandTotal;
      } else {
        $order->total_bill = $totGrandTotal + $deliveryFee;
      }

      $order->save();

      DB::commit();

      return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
        ->withData($order)
        ->withHttpCode(HttpResponse::HTTP_CREATED)
        ->withMessage("Transaksi berhasil")
        ->build();
    } catch (\Exception $e) {
      DB::rollBack();
      return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withMessage("An error occurred while creating the order.")
        ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withData(['error' => $e->getMessage()])
        ->build();
    }
  }

  public function repeatOrder(RepeatOrderRequest $request)
  {
    DB::beginTransaction();

    try {
      $paymentMethod = PaymentMethod::select('id')->where('uuid', $request->payment_method)->first();
      $customer = $request->customer ? Customer::where('uuid', $request->customer)->first() : null;
      $deliveryMethod = DeliveryMethod::select('id', 'delivery_type', 'price')->where('uuid', $request->delivery['method'])->first();
      $totalQty = collect($request->order_package)
        ->flatMap(fn($package) => $package['products'])
        ->sum('qty');
      $grandTotal = 0;
      $orderNo = $this->generateOrderNumber(Auth::user()->branch);

      $isFirstOrder = false;
      if ($customer) {
        $existingOrder = Order::where('customer', $customer->id)->exists();
        $isFirstOrder = !$existingOrder;
      }

      $address = CustomerAddress::with(['province', 'city', 'district', 'village'])->where('uuid', $request->delivery['address'])->first();
      $fullAddress = "{$address->name}, {$address->province->name}, {$address->city->name}, {$address->district->name}, {$address->village->name}, {$address->address}, {$address->postcode}";
      $orderData = [
        'order_method' => 'sales_order',
        'order_type' => $request->order_type,
        'status_method' => $isFirstOrder ? 'first_order' : 'repeat_order',
        'orderno' => $orderNo,
        'qty' => $totalQty,
        'payment_method' => $paymentMethod->id,
        'split_box' => $request->split_box,
        'delivered_time' => $request->delivered_time,
        'delivery_method' => $deliveryMethod->id,
        'delivery_date' => $request->delivery['date'],
        'delivery_price' => $request->delivery['price'],
        'address_id' => $address ? $address->id : null,
        'address' => $address ? $fullAddress : null,
        'customer' => $customer ? $customer->id : null,
        'branch' => Auth::user()->branch,
        'created_by' => Auth::user()->id,
      ];

      $order = Order::create($orderData);

      foreach ($request->order_package as $package) {
        $productPackage = ProductPackage::where('uuid', $package['product_package'])->first();
        $packageQty = count($package['products']);
        $packageLimit = $productPackage->qty;

        if ($packageQty < $packageLimit) {
          DB::rollBack();
          return ResponseBuilder::asError(HttpResponse::HTTP_BAD_REQUEST)
            ->withMessage("Jumlah produk dalam paket tidak boleh kurang dari {$packageLimit}")
            ->withHttpCode(HttpResponse::HTTP_BAD_REQUEST)
            ->build();
        }

        $packageTotal = 0;

        if ($productPackage->id == 1) {
          $hasSpecialPackages = false;
          $hasNoSpecialPackages = false;

          $specialPackageCount = 0;
          foreach ($request->order_package as $checkPackage) {
            $checkProductPackage = ProductPackage::where('uuid', $checkPackage['product_package'])->first();
            if ($checkProductPackage->id == 1) {
              $specialPackageCount++;
            } else {
              $hasNoSpecialPackages = true;
            }
          }

          if ($specialPackageCount > 1) {
            $hasSpecialPackages = true;
          }

          if (
            ($productPackage->qty > 1 && $productPackage->price_adt > 0) ||
            $hasNoSpecialPackages ||
            $hasSpecialPackages
          ) {
            $packageTotal = $productPackage->price_adt;
          } else {
            $packageTotal = $productPackage->price;
          }
        } else {
          $packageTotal = $productPackage->price;
        }

        $additionalItemsTotal = 0;
        if ($packageQty > $packageLimit) {
          $additionalItems = array_slice($package['products'], $packageLimit);
          foreach ($additionalItems as $additionalItem) {
            $additionalProduct = Product::where('uuid', $additionalItem['uuid'])->first();
            if ($additionalProduct) {
              $additionalItemsTotal += $additionalProduct->price * $additionalItem['qty'];
            }
          }
        }

        if ($productPackage->additional_price == 0) {
          $packageTotal += $additionalItemsTotal;
        } else {
          $packageTotal;
        }

        $grandTotal += $packageTotal;

        $orderHead = OrderHead::create([
          'order_id' => $order->id,
          'orderno' => $orderNo,
          'order_type' => $order->order_type,
          'address_id' => $address ? $address->id : null,
          'address' => $address ? $fullAddress : null,
          'customer' => $customer ? $customer->id : null,
          'product_package' => $productPackage->id,
          'branch' => Auth::user()->branch,
          'delivery_date' => $order->delivery_date,
          'split_box' => $order->split_box,
          'delivered_time' => $order->delivered_time,
          'created_by' => Auth::user()->id,
        ]);

        foreach ($package['products'] as $productDetail) {
          $product = Product::where('uuid', $productDetail['uuid'])->first();

          if ($request->order_type == 'ready_stock') {
            $excludedUuids = [
              'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
              'b555ae0e-e097-49ff-8965-4d8d1063306c',
              '60071925-5b56-49fb-9891-4120ffbdabff',
              '38c49722-3d34-4eab-b4c9-9f01d991555d',
              '6297e9f7-24f3-4dab-b884-5b51b87f3778'
            ];
            if (
              $productDetail['uuid'] === '857ebf56-e185-454a-870d-c4de07523aab' ||
              !in_array($productDetail['uuid'], $excludedUuids)
            ) {
              $stockProduct = StockProduct::where('branch_id', Auth::user()->branch)
                ->where('product_id', $product->id)
                ->first();

              if (!$stockProduct || $stockProduct->qty < $productDetail['qty']) {
                DB::rollBack();
                return ResponseBuilder::asError(HttpResponse::HTTP_BAD_REQUEST)
                  ->withMessage("Stok tidak mencukupi untuk produk {$product->name}")
                  ->withHttpCode(HttpResponse::HTTP_BAD_REQUEST)
                  ->build();
              }

              $stockProduct->qty -= $productDetail['qty'];
              $stockProduct->save();

              // Tambahkan ini ↓↓↓↓↓
              if ($productDetail['uuid'] === '857ebf56-e185-454a-870d-c4de07523aab') {
                $adjustment = $productDetail['qty'];
                $relatedProductUuids = [
                  'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
                  'b555ae0e-e097-49ff-8965-4d8d1063306c',
                  '60071925-5b56-49fb-9891-4120ffbdabff',
                  '38c49722-3d34-4eab-b4c9-9f01d991555d',
                  '6297e9f7-24f3-4dab-b884-5b51b87f3778',
                ];

                foreach ($relatedProductUuids as $relatedUuid) {
                  $relatedProduct = Product::where('uuid', $relatedUuid)->first();
                  if (!$relatedProduct)
                    continue;

                  $calculated = ($adjustment * 6) / 6 / 5;
                  $autoAdjustmentQty = ceil($calculated);

                  if ($relatedUuid === '60071925-5b56-49fb-9891-4120ffbdabff') {
                    $autoAdjustmentQty *= 2;
                  }

                  $relatedStock = StockProduct::firstOrNew([
                    'branch_id' => Auth::user()->branch,
                    'product_id' => $relatedProduct->id
                  ]);

                  $relatedStock->qty = $autoAdjustmentQty;
                  $relatedStock->save();
                }
              }
            }
          }

          OrderDetail::create([
            'order_head_id' => $orderHead->id,
            'orderno' => $orderNo,
            'tanggal' => $order->delivery_date,
            'product' => $product->id,
            'branch' => Auth::user()->branch,
            'created_by' => Auth::user()->id,
            'price' => $product->price,
            'delivery_date' => $order->delivery_date,
            'total' => $productDetail['qty'] * $product->price,
            'qty' => $productDetail['qty'],
            'request' => $productDetail['request'] ?? ''
          ]);
        }
      }

      $totalProductPrice = collect($request->order_package)
        ->flatMap(fn($package) => $package['products'])
        ->sum(function ($productDetail) {
          $product = Product::where('uuid', $productDetail['uuid'])->first();
          return $product ? ($product->price * $productDetail['qty']) : 0;
        });

      $order->total_product_price = $totalProductPrice;

      $uniqueCode = UniqueCodeService::generate($paymentMethod->id);
      $grandTotalWithoutCode = floor($grandTotal / 1000) * 1000;
      $totGrandTotal = $grandTotalWithoutCode + $uniqueCode;

      $deliveryFee = (float) $request->delivery['price'];
      $order->unique_code = $uniqueCode;
      $order->grand_total = $totGrandTotal + $deliveryFee;

      if ($deliveryMethod->delivery_type == 'private_courier') {
        $order->total_bill = $totGrandTotal;
      } else {
        $order->total_bill = $totGrandTotal + $deliveryFee;
      }

      $order->save();

      DB::commit();

      return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
        ->withData($order)
        ->withHttpCode(HttpResponse::HTTP_CREATED)
        ->withMessage("Transaksi berhasil")
        ->build();
    } catch (\Exception $e) {
      DB::rollBack();
      return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withMessage("An error occurred while creating the order.")
        ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withData(['error' => $e->getMessage()])
        ->build();
    }
  }

  private function processOrderPackages(array $orderPackages, Order $order, string $orderNo, ?Customer $customer, ?CustomerAddress $address = null, ?string $fullAddress = null, string $orderType = 'first_order')
  {
    $grandTotal = 0;
    $totalProductPrice = 0;

    foreach ($orderPackages as $package) {
      $productPackage = ProductPackage::where('uuid', $package['product_package'])->first();
      $packageQty = count($package['products']);
      $packagePrice = $productPackage->price;
      $packageLimit = $productPackage->qty;

      if ($packageQty < $packageLimit) {
        throw new \Exception("Jumlah produk dalam paket tidak boleh kurang dari {$packageLimit}");
      }

      $totalPrice = $packagePrice;

      if ($productPackage->id == 1 && count($orderPackages) > 1) {
        $totalPrice = $productPackage->minimum_adt * $productPackage->price_adt;
      }

      $totalProductPrice += collect($package['products'])
        ->sum(fn($productDetail) => Product::where('uuid', $productDetail['uuid'])->value('price'));

      if ($packageQty > $packageLimit) {
        $extraProducts = array_slice($package['products'], $packageLimit);
        foreach ($extraProducts as $productDetail) {
          $product = Product::where('uuid', $productDetail['uuid'])->first();
          $totalPrice += $productDetail['qty'] * $product->price;
        }
      }

      $grandTotal += $totalPrice;

      $orderHead = OrderHead::create([
        'order_id' => $order->id,
        'orderno' => $orderNo,
        'address_id' => $address?->id,
        'address' => $fullAddress,
        'customer' => $customer?->id,
        'product_package' => $productPackage->id,
        'branch' => Auth::user()->branch,
        'delivery_date' => $order->delivery_date,
        'split_box' => $order->split_box,
        'delivered_time' => $order->delivered_time,
        'created_by' => Auth::user()->id,
      ]);

      foreach ($package['products'] as $productDetail) {
        $product = Product::where('uuid', $productDetail['uuid'])->first();

        if ($orderType === 'ready_stock') {
          $stockProduct = StockProduct::where('branch_id', Auth::user()->branch)
            ->where('product_id', $product->id)
            ->first();

          if (!$stockProduct || $stockProduct->qty < $productDetail['qty']) {
            throw new \Exception("Stok tidak mencukupi untuk produk {$product->name}");
          }

          $stockProduct->qty -= $productDetail['qty'];
          $stockProduct->save();
        }

        OrderDetail::create([
          'order_head_id' => $orderHead->id,
          'orderno' => $orderNo,
          'tanggal' => $order->delivery_date,
          'product' => $product->id,
          'branch' => Auth::user()->branch,
          'created_by' => Auth::user()->id,
          'price' => $product->price,
          'total' => $productDetail['qty'] * $product->price,
          'qty' => $productDetail['qty'],
          'delivery_date' => $order->delivery_date,
          'request' => $productDetail['request']
        ]);
      }
    }

    return [
      'grandTotal' => $grandTotal,
      'totalProductPrice' => $totalProductPrice
    ];
  }

  public function show($uuid)
  {
    $order = Order::select('id', 'uuid', 'orderno', 'order_method', 'status_method', 'address_id', 'address', 'status', 'grand_total', 'total_bill', 'payment_method', 'branch', 'split_box', 'created_by', 'request_delete_at', 'created_at')->where('uuid', $uuid)
      ->with([
        'orderPackage:id,order_id,product_package,voucher,delivery_date,customer,address_id,address,order_type',
        'orderPackage.productPackages:id,uuid,name,image,price',
        'orderPackage.orderDetails:id,product,order_head_id,qty,price,total',
        'orderPackage.orderDetails.product:id,uuid,name,potongan,description,catatan,image,price',
        'payment_method:id,name',
        'branch:id,name',
        'created_by:id,name,image',
      ])
      ->first();

    if (!$order)
      throw new NotFoundHttpException('Not Found');

    return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
      ->withData($order)
      ->withHttpCode(HttpResponse::HTTP_OK)
      ->withMessage("Show Order Successfully")
      ->build();
  }

  public function update(Request $request, $uuid)
  {

    $requestData = $request->validate([
      'grand_total' => 'required|string|max:255',
      'total_payment' => 'required|string|max:255',
      'changes' => 'required|string|max:255',
      'address' => 'nullable|string|max:255',
      'payment_method' => 'required|exists:payment_methods,uuid',
      'customer' => 'nullable|exists:customers,uuid',
      'order_detail' => 'required|array',
      'order_detail.*.product' => 'required|exists:products,uuid',
      'order_detail.*.qty' => 'required|integer|min:1',
      'order_detail.*.price' => 'required|numeric|min:0',
      'order_detail.*.total' => 'required|numeric|min:0',
    ]);

    $paymentMethod = PaymentMethod::select('id')->where('uuid', $request->payment_method)->first();
    $customer = Customer::select('id')->where('uuid', $request->customer)->first();
    $product = Product::select('id')->where('uuid', $request->order_detail->product)->first();

    if ($request->customer) {
      $customer = Customer::select('id')->where('uuid', $request->customer)->first();
    }

    $requestData['payment_method'] = $paymentMethod->id;
    $requestData['customer'] = $customer->id ? $customer->id : null;
    $requestData['branch'] = Auth::user()->branch;
    $requestData['created_by'] = Auth::user()->id;

    $order = Order::where('uuid', $uuid)->first();
    if (!$order)
      throw new NotFoundHttpException('Not Found');

    $order->update($requestData);

    return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
      ->withData($requestData)
      ->withHttpCode(HttpResponse::HTTP_OK)
      ->withMessage("Update Order Successfully")
      ->build();
  }

  public function requestDelete($uuid)
  {
    DB::beginTransaction();
    try {
      $order = Order::where('uuid', $uuid)->first();

      if (!$order) {
        throw new NotFoundHttpException('Order not found');
      }

      if ($order->request_delete_at) {
        return ResponseBuilder::asError(HttpResponse::HTTP_BAD_REQUEST)
          ->withMessage("Permintaan delete sudah diajukan sebelumnya.")
          ->withHttpCode(HttpResponse::HTTP_BAD_REQUEST)
          ->build();
      }

      $order->request_delete_at = \Carbon\Carbon::now();
      $order->status = 'request_delete';
      $order->save();

      DB::commit();

      return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
        ->withMessage("Permintaan delete order berhasil diajukan.")
        ->withHttpCode(HttpResponse::HTTP_OK)
        ->build();
    } catch (\Exception $e) {
      DB::rollBack();
      return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withMessage("Terjadi kesalahan saat mengajukan permintaan delete order.")
        ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withData(['error' => $e->getMessage()])
        ->build();
    }
  }

  public function destroy($uuid)
  {
    DB::beginTransaction();
    try {
      $order = Order::where('uuid', $uuid)->first();

      if (!$order)
        throw new NotFoundHttpException('Not Found');

      $orderDetails = OrderDetail::where('order', $order->id)->get();

      foreach ($orderDetails as $detail) {
        $stockProduct = StockProduct::where('branch_id', $detail->branch)
          ->first();

        if ($stockProduct) {
          $stockProduct->qty += $detail->qty;
          $stockProduct->save();
        }
      }

      OrderDetail::where('order', $order->id)->delete();
      $order->status = 'deleted';
      $order->save();
      $order->delete();

      DB::commit();

      return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
        ->withHttpCode(HttpResponse::HTTP_OK)
        ->withMessage("Delete Order Successfully and Stock Restored")
        ->build();
    } catch (\Exception $e) {
      DB::rollBack();
      return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withMessage("An error occurred while deleting the order.")
        ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
        ->withData(['error' => $e->getMessage()])
        ->build();
    }
  }
}
