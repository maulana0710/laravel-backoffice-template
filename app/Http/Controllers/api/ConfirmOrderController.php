<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Http\Requests\UpdateOrderPackageRequest;
use App\Models\City;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\Order;
use App\Models\OrderDeliveryDetail;
use App\Models\OrderDeliveryHead;
use App\Models\OrderHead;
use App\Models\Province;
use App\Models\Village;
use App\Models\VisitTracker;
use App\Services\UploadFileService;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Illuminate\Support\Facades\Log;
use DB;
use Exception;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ConfirmOrderController extends Controller
{
  public function getCustomer($order_uuid)
  {
    try {
      $order = Order::select('customer')->where('uuid', $order_uuid)->firstOrFail();
      $customer = Customer::where('id', $order->customer)->select('id', 'uuid', 'name', 'phone', 'email', 'dob', 'gender')->first();

      return ResponseBuilder::asSuccess()
        ->withData($customer)
        ->build();
    } catch (\Throwable $th) {

      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function updateCustomer(Request $request, $order_uuid)
  {
    $validatedData = $request->validate([
      "name" => "required|string|max:255",
      "phone" => "required|string|max:255",
      "email" => "required|email|max:255",
      "dob" => "required|date",
      "gender" => "required|in:P,L",
    ]);

    try {
      $order = Order::where('uuid', $order_uuid)->first();
      $customer = Customer::where('id', $order->customer)->first();

      $customer->update($validatedData);

      return ResponseBuilder::asSuccess()
        ->withMessage('Customer updated successfully')
        ->withData($customer)
        ->withMessage('Customer updated successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function getAddressByIdCustomer($order_uuid)
  {
    try {
      $order = Order::select('customer')->where('uuid', $order_uuid)->firstOrFail();

      if (!$order) return ResponseBuilder::asError(500)->withMessage('Order not found')->build();

      $customer = Customer::where('id', $order->customer)->select('id')->first();

      $addressCustomer = CustomerAddress::with([
        'province:id,name',
        'city:id,name',
        'district:id,name',
        'village:id,name'
      ])
        ->where('customer', $customer->id)
        ->select('id', 'uuid', 'name', 'customer', 'phone', 'province_id', 'city_id', 'district_id', 'village_id', 'postcode', 'address')
        ->get()
        ->map(function ($address) {
          return [
            'id' => $address->id,
            'uuid' => $address->uuid,
            'name' => $address->name,
            'customer' => $address->customer,
            'phone' => $address->phone,
            'postcode' => $address->postcode,
            'address' => implode(', ', array_filter([
              $address->address,
              $address->village ? $address->village->name : null,
              $address->district ? $address->district->name : null,
              $address->city ? $address->city->name : null,
              $address->province ? $address->province->name : null,
            ]))
          ];
        });

      return ResponseBuilder::asSuccess()
        ->withData($addressCustomer)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }


  public function getOrderPackage($order_uuid)
  {
    try {
      $order = Order::where('uuid', $order_uuid)->firstOrFail();

      $orderPackage = OrderHead::where('order_id', $order->id)
        ->with('productPackages:id,uuid,name,qty,image,description,price,price_adt')
        ->select('id', 'orderno', 'address_id', 'address', 'delivery_date', 'product_package')
        ->get();

      $addressIds = $orderPackage->pluck('address_id')->filter()->unique();

      if ($addressIds->isNotEmpty()) {
        $addressCustomers = CustomerAddress::with([
          'province:id,name',
          'city:id,name',
          'district:id,name',
          'village:id,name'
        ])
          ->whereIn('id', $addressIds)
          ->select('id', 'uuid', 'name', 'customer', 'phone', 'province_id', 'city_id', 'district_id', 'village_id', 'postcode', 'address')
          ->get()
          ->keyBy('id');

        $orderPackage->transform(function ($package) use ($addressCustomers) {
          if (isset($addressCustomers[$package->address_id])) {
            $address = $addressCustomers[$package->address_id];
            $package->address = implode(', ', array_filter([
              $address->address,
              $address->village->name ?? null,
              $address->district->name ?? null,
              $address->city->name ?? null,
              $address->province->name ?? null,
            ]));
          }
          return $package;
        });
      }

      return ResponseBuilder::asSuccess()
        ->withData($orderPackage)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }


  public function updateOrderPackage(UpdateOrderPackageRequest $request, $order_uuid)
  {
    $validatedData = $request->validated();

    try {
      $order = Order::where('uuid', $order_uuid)->first();
      $orderPackage = OrderHead::where('order_id', $order->id)->get();
      $customerAddress = CustomerAddress::with(['province', 'city', 'district', 'village'])->where('id', $order->address_id)->first();

      $customerAddress->update([
        'name' => $validatedData['name'],
        'province_id' => $validatedData['province'],
        'city_id' => $validatedData['city'],
        'district_id' => $validatedData['district'],
        'village_id' => $validatedData['village'],
        'postcode' => $validatedData['postcode'],
        'address' => $validatedData['address'],
      ]);

      $fullAddress = "{$customerAddress->name}, {$customerAddress->province->name}, {$customerAddress->city->name}, {$customerAddress->district->name}, {$customerAddress->village->name}, {$customerAddress->address}, {$customerAddress->postcode}";

      $order->update([
        'delivery_date' => $validatedData['delivery_date'],
        'address' => $fullAddress,
      ]);

      foreach ($orderPackage as $package) {
        $package->update([
          'delivery_date' => $validatedData['delivery_date'],
          'address' => $fullAddress,
        ]);
      }

      $updatePackages = [];
      if ($request->has('packages')) {
        foreach ($request->packages as $package) {
          $orderPackage = OrderHead::where('id', $package['id'])->first();

          $customerAddress = CustomerAddress::updateOrCreate(
            ['id' => $orderPackage->address_id],
            [
              'name' => $package['name'],
              'province_id' => $package['province'],
              'city_id' => $package['city'],
              'district_id' => $package['district'],
              'village_id' => $package['village'],
              'postcode' => $package['postcode'],
              'address' => $package['address'],
            ]
          );
          $customerAddress->load(['province', 'city', 'district', 'village']);

          $fullAddress = "{$customerAddress->name}, {$customerAddress->province->name}, {$customerAddress->city->name}, {$customerAddress->district->name}, {$customerAddress->village->name}, {$customerAddress->address}, {$customerAddress->postcode}";

          $orderPackage->update([
            'delivery_date' => $package['delivery_date'],
            'address_id' => $customerAddress->id,
            'address' => $fullAddress,
          ]);

          $updatePackages['items'][] = $orderPackage;
        }
      }

      return ResponseBuilder::asSuccess()
        ->withMessage('Order Package updated successfully')
        ->withData(empty($updatePackages) ? $orderPackage : $updatePackages)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function updatePackage(Request $request)
  {
    try {
      $updateData = [];

      if ($request->filled('delivery_date')) {
        $updateData['delivery_date'] = $request['delivery_date'];
      }

      if ($request->filled('address_id')) {
        $customerAddress = CustomerAddress::with(['province', 'city', 'district', 'village'])
          ->where('id', $request['address_id'])
          ->first();

        if ($customerAddress) {
          $updateData['address_id'] = $request['address_id'];

          $fullAddress = $customerAddress->address;

          if ($customerAddress->village && $customerAddress->village->name) {
            $fullAddress .= ", " . $customerAddress->village->name;
          }

          if ($customerAddress->district && $customerAddress->district->name) {
            $fullAddress .= ", " . $customerAddress->district->name;
          }

          if ($customerAddress->city && $customerAddress->city->name) {
            $fullAddress .= ", " . $customerAddress->city->name;
          }

          if ($customerAddress->province && $customerAddress->province->name) {
            $fullAddress .= ", " . $customerAddress->province->name;
          }

          if ($customerAddress->postcode) {
            $fullAddress .= " " . $customerAddress->postcode;
          }

          $updateData['address'] = $fullAddress;
        }
      }

      if (!empty($updateData) && is_array($request['orderhead_ids'])) {
        OrderHead::whereIn('id', $request['orderhead_ids'])->update($updateData);

        $orderIds = OrderHead::whereIn('id', $request['orderhead_ids'])
          ->pluck('order_id')
          ->toArray();

        Order::whereIn('id', $orderIds)->update($updateData);
      }

      return ResponseBuilder::asSuccess()
        ->withMessage('Order packages updated successfully')
        ->withData($updateData)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }


  public function createOrUpdateCustomerAddress(Request $request)
  {
    $validatedData = $request->validate([
      'customer' => 'required|exists:customers,id',
      'name' => 'required|string|max:255',
      'phone' => 'required|string|max:255',
      'province_id' => 'required|exists:provinces,id',
      'city_id' => 'required|exists:cities,id',
      'district_id' => 'required|exists:districts,id',
      'village_id' => 'required|exists:villages,id',
      'postcode' => 'required|integer',
      'address' => 'required|string|max:255',
    ]);

    try {
      $customer = Customer::find($request->customer);
      if (!$customer) {
        return ResponseBuilder::asError(404)
          ->withMessage('Customer not found')
          ->build();
      }

      if ($request->filled('id')) {
        $customerAddress = CustomerAddress::find($request->id);

        if (!$customerAddress) {
          return ResponseBuilder::asError(404)
            ->withMessage('Customer Address not found')
            ->build();
        }

        $customerAddress->update($validatedData);
      } else {
        $customerAddress = CustomerAddress::create($validatedData);
      }

      return ResponseBuilder::asSuccess()
        ->withData($customerAddress)
        ->withMessage('Customer Address saved successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function deleteAddress($uuid)
  {
    try {
      $customerAddress = CustomerAddress::where('uuid', $uuid)->first();
      if (!$customerAddress) {
        return ResponseBuilder::asError(500)
          ->withMessage('Customer Address not found')
          ->build();
      }
      $customerAddress->delete();

      return ResponseBuilder::asSuccess()
        ->withMessage('Customer Address deleted successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function getPayment($order_uuid)
  {
    try {
      $order = Order::where('uuid', $order_uuid)
        ->with(
          'payment_method:id,uuid,name',
          'customer:id,uuid,name,phone,email,dob,gender',
          'customerAddress:id,province_id,city_id,district_id,village_id,postcode',
          'customerAddress.province:id,name',
          'customerAddress.city:id,name',
          'customerAddress.district:id,name',
          'customerAddress.village:id,name',
        )
        ->select('id', 'uuid', 'orderno', 'status', 'order_type', 'payment_method', 'qty', 'payment_date', 'grand_total', 'total_bill', 'delivery_price', 'delivery_method', 'customer', 'address_id')
        ->first();
      $order->account_number = "0651688794";
      $order->account_name = "CV BOGA BERKAT UTAMA";

      return ResponseBuilder::asSuccess()
        ->withData($order)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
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

  public function updatePayment(Request $request, $order_uuid)
  {
    try {
      $validatedData = $request->validate([
        "account_name" => "required|string|max:255",
        "total_payment" => "required|numeric|min:0",
        "payment_proof" => "required|image|mimes:jpeg,png,jpg|max:2048",
      ]);

      $order = Order::where('uuid', $order_uuid)->first();

      if ($validatedData['total_payment'] < $order->grand_total) {
        return ResponseBuilder::asError(500)
          ->withMessage('Total payment must be greater than grand total')
          ->build();
      }

      $imagePath = UploadFileService::upload($validatedData["payment_proof"], 'payment-proof');

      DB::beginTransaction();

      try {
        $order->update([
          'payment_proof' => $imagePath,
          'total_payment' => $validatedData['total_payment'],
          'payment_date' => now(),
          'account_name' => $validatedData['account_name'],
          'status' => 'success'
        ]);

        OrderHead::where('order_id', $order->id)->update(['status' => 'success']);

        if ($order->order_type === 'ready_stock') {
          $today = date('Y-m-d');

          $orderDeliveryHead = OrderDeliveryHead::where('delivery_date', $today)
            ->where('branch_id', $order->branch)
            ->latest()
            ->first();

          if ($orderDeliveryHead) {
            $this->createDeliveryDetail($order, $orderDeliveryHead);
          }
        }

        DB::commit();

        return ResponseBuilder::asSuccess()
          ->withMessage('Payment updated successfully')
          ->withData($order)
          ->build();
      } catch (\Throwable $innerEx) {
        DB::rollBack();
        throw $innerEx;
      }
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  /**
   * Create delivery detail for an order using existing delivery head
   *
   * @param \App\Models\Order $order
   * @param \App\Models\OrderDeliveryHead $deliveryHead
   * @return void
   */
  private function createDeliveryDetail($order, $deliveryHead)
  {
    $orderDeliveryDetail = OrderDeliveryDetail::create([
      'barcode' => $order->id,
      'product_package' => null,
      'custom_request' => null,
      'delivery_date' => $deliveryHead->delivery_date,
      'branch_id' => $order->branch,
      'production_code' => $deliveryHead->production_code,
      'customer' => $order->customer,
      'address_id' => $order->address_id,
      'address' => $order->address,
    ]);

    $order->update(['production_code' => $deliveryHead->production_code]);

    OrderHead::where('order_id', $order->id)->update([
      'production_code' => $deliveryHead->production_code
    ]);
  }

  public function getProvinces()
  {
    $provinces = Province::where('fl_active', '1')->select('id', 'name')->get();

    return ResponseBuilder::asSuccess()
      ->withMessage('Success get province')
      ->withData($provinces)
      ->build();
  }

  public function getCitiesByProvince($province_id, Request $request)
  {
    $search = $request->query('search');
    $query = City::where('fl_active', '1')->where('province', $province_id)->select('id', 'name');

    if ($search) {
      $query->where('name', 'like', "%$search%");
    }

    $cities = $query->get();

    return ResponseBuilder::asSuccess()
      ->withMessage('Success get city')
      ->withData($cities)
      ->build();
  }

  public function getDistrictsByCity($city_id, Request $request)
  {
    $search = $request->query('search');
    $query = District::where('city', $city_id)->select('id', 'name');

    if ($search) {
      $query->where('name', 'like', "%$search%");
    }

    $districts = $query->get();

    return ResponseBuilder::asSuccess()
      ->withMessage('Success get district')
      ->withData($districts)
      ->build();
  }

  public function getVillagesByDistrict($district_id, Request $request)
  {
    $search = $request->query('search');
    $query = Village::where('district', $district_id)->select('id', 'name', 'postcode');

    if ($search) {
      $query->where('name', 'like', "%$search%");
    }

    $villages = $query->get();

    return ResponseBuilder::asSuccess()
      ->withMessage('Success get village')
      ->withData($villages)
      ->build();
  }

  public function purchase(Request $request)
  {
    try {
      $hashedData = function ($data) {
        return hash('sha256', $data);
      };

      $data = [
        "data" => [[
          "event_id" => $request->id,
          "event_name" => 'Purchase',
          "event_time" => time(),
          "user_data" => [
            "client_ip_address" => $request->ip(),
            "client_user_agent" => $request->header('user-agent'),
            "ph" => $hashedData($request->phone),
            "em" => $hashedData($request->email ?? null),
            "fn" => $hashedData($request->fname),
            "ln" => $hashedData($request->lname ?? null),
            "db" => $hashedData($request->dob ?? null),
            "ge" => $hashedData($request->gender ?? null),
            "ct" => $hashedData($request->ct ?? null),
            "st" => $hashedData($request->st ?? null),
            "zp" => $hashedData($request->zp ?? null),
            "country" => $hashedData('ID'),
            "fbc" => $request->fbc ?? null,
            "fbp" => $request->fbp ?? null,
            "external_id" => $request->chat_id ?? null,
          ],
          "currency" => "IDR",
          "value" => $request->grandtotal,
          "custom_data" => [
            "platform" => $request->platform,
            "content_name" => $request->content_name,
            "content_category" => $request->content_category,
            "description" => $request->utm_source,
            "order_id" => $request->orderno,
          ],
          "action_source" => "website",
          "event_source_url" => $request->url,
        ]],
        "test_event_code" => "TEST63237",
        "access_token" => "EAAJgS0p1ytsBOyNvdnldrjVEFCZCFTrXpJ3ZBYk3H8j1KJrINIhxiinpzHAIXymfW7FGFjCx0zJik3BtE32zX97Q94VMilp6ZBjhBITGjnnEZA0b4ZBMoHZAHZBjpMpWijZBfJaMYZCx3TmvcoJjUpP2he9mhNz9llkgOXZC5ZC0yzSuNQmepj75sDJc2mIc21UBrM4egZDZD"
      ];

      $dataString = json_encode($data);
      $ch = curl_init('https://graph.facebook.com/v21.0/762875271742615/events');
      curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => "POST",
        CURLOPT_POSTFIELDS => $dataString,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
          'Content-Type: application/json',
          'Content-Length: ' . strlen($dataString),
        ],
      ]);

      $response = curl_exec($ch);
      $err = curl_error($ch);
      curl_close($ch);

      $logData = [
        'event_name' => 'Purchase',
        'event_id' => $request->id,
      ];

      if ($err) {
        $logData['error'] = $err;
        Log::channel('debug_log')->info("cURL Error:", $logData);
      } else {
        $logData['response'] = $response;
        Log::channel('debug_log')->info("Event Response:", $logData);
      }

      $response = VisitTracker::create([
        'event' => 'Purchase',
        'ip_address' => $request->ip(),
        'platform' => $request->platform ?? null,
        'category' => $request->category ?? null,
        'event_id' => $request->id ?? null,
        'user_agent' => $request->header('user-agent'),
        'url' =>  $request->url ?? null,
        'content_name' => $request->content_name ?? null,
        'content_category' => $request->content_category ?? null,
        'chat_id' => $request->chat_id ?? null,
        'utm_source' => $request->utm_source ?? null,
        'value' => $request->grandtotal ?? null,
        'orderno' => $request->orderno ?? null,
        'phone' => $request->phone ?? null,
        'clid' => $request->clid ?? null,
        'fbp' => $request->fbp ?? null,
        'fbc' => $request->fbc ?? null,
      ]);

      return response()->json([
        'status' => 200,
        'message' => $response,
      ]);
    } catch (Exception $e) {
      return response()->json([
        'status' => 500,
        'message' => $e->getMessage(),
      ]);
    }
  }

  public function getAllLocation(Request $request)
  {
    try {
      $search = $request->input('search');

      $villages = Village::select(
        'villages.postcode',
        'villages.id as village_id',
        'villages.name as village_name',
        'districts.id as district_id',
        'districts.name as disctric_name',
        'cities.id as city_id',
        'cities.name as city_name',
        'provinces.id as province_id',
        'provinces.name as province_name'
      )
        ->join('districts', 'villages.district', '=', 'districts.id')
        ->join('cities', 'districts.city', '=', 'cities.id')
        ->join('provinces', 'cities.province', '=', 'provinces.id')
        ->where('provinces.fl_active', 1)
        ->where('cities.fl_active', 1)
        ->where(function ($query) use ($search) {
          $query->where('villages.name', 'like', "%$search%")
            ->orWhere('districts.name', 'like', "%$search%")
            ->orWhere('cities.name', 'like', "%$search%")
            ->orWhere('villages.postcode', 'like', "%$search%");
        })
        ->get();

      return ResponseBuilder::asSuccess()
        ->withData($villages)
        ->withMessage('Data Kelurahan Berhasil Didapatkan')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }
}
