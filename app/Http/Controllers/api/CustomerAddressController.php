<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Models\City;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\District;
use App\Models\Province;
use App\Models\Village;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomerAddressController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index()
  {
    try {
      $customerAddress = CustomerAddress::select('id', 'uuid', 'customer', 'name', 'phone', 'postcode', 'address', 'province_id', 'city_id', 'district_id', 'village_id')
        ->with(['customer:id,uuid,name,phone,email,dob,gender', 'province:id,name', 'city:id,name', 'district:id,name', 'village:id,name'])
        ->get()
        ->makeHidden(['province_id', 'city_id', 'district_id', 'village_id']);

      return ResponseBuilder::asSuccess()
        ->withData($customerAddress)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function store(Request $request)
  {
    $validatedData = $request->validate([
      'customer' => 'required|exists:customers,uuid',
      'name' => 'required|string|max:255',
      'phone' => 'required|string|max:255',
      'province' => 'required|exists:provinces,id',
      'city' => 'required|exists:cities,id',
      'district' => 'required|exists:districts,id',
      'village' => 'required|exists:villages,id',
      'postcode' => 'required|integer',
      'address' => 'required|string|max:255',
    ]);

    try {
      $customer = Customer::where('uuid', $request->customer)->first();

      $validatedData['customer'] = $customer->id;
      $validatedData['province_id'] = $validatedData['province'];
      $validatedData['city_id'] = $validatedData['city'];
      $validatedData['district_id'] = $validatedData['district'];
      $validatedData['village_id'] = $validatedData['village'];

      unset($validatedData['province']);
      unset($validatedData['city']);
      unset($validatedData['district']);
      unset($validatedData['village']);

      $customerAddress = CustomerAddress::create($validatedData);

      return ResponseBuilder::asSuccess()
        ->withData($customerAddress)
        ->withMessage('Customer Address created successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function show($uuid)
  {
    $customerAddresses = CustomerAddress::with([
      'customer:id,uuid,name,phone,email,dob,gender',
      'province:id,name',
      'city:id,name',
      'district:id,name',
      'village:id,name'
    ])
      ->select('id', 'uuid', 'customer', 'name', 'phone', 'postcode', 'address', 'province_id', 'city_id', 'district_id', 'village_id')
      ->whereHas('customer', function ($query) use ($uuid) {
        $query->where('uuid', $uuid);
      })
      ->get()
      ->makeHidden(['province_id', 'city_id', 'district_id', 'village_id']);


    if ($customerAddresses->isEmpty()) {
      return ResponseBuilder::asError(HttpResponse::HTTP_NOT_FOUND)
        ->withMessage("No addresses found for this customer")
        ->withHttpCode(HttpResponse::HTTP_NOT_FOUND)
        ->build();
    }

    return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
      ->withData($customerAddresses)
      ->withHttpCode(HttpResponse::HTTP_OK)
      ->withMessage("Customer addresses retrieved successfully")
      ->build();
  }

  public function update(Request $request, CustomerAddress $customerAddress)
  {
    $validatedData = $request->validate([
      'customer' => 'required|exists:customers,uuid',
      'name' => 'required|string|max:255',
      'phone' => 'required|string|max:255',
      'province' => 'required|exists:provinces,id',
      'city' => 'required|exists:cities,id',
      'district' => 'required|exists:districts,id',
      'village' => 'required|exists:villages,id',
      'postcode' => 'required|integer',
      'address' => 'required|string|max:255',
    ]);

    try {
      $customer = Customer::where('uuid', $request->customer)->first();
      $validatedData['customer'] = $customer->id;
      $customerAddress->update($validatedData);

      return ResponseBuilder::asSuccess()
        ->withData($customerAddress)
        ->withMessage('Customer Address updated successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function destroy(string $id)
  {
    try {
      $customerAddress = CustomerAddress::where('uuid', $id)->firstOrFail();
      $customerAddress->delete();

      return ResponseBuilder::asSuccess()
        ->withData($customerAddress)
        ->withMessage('Customer Address deleted successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }


  public function provincesList()
  {
    try {
      $province = Province::where('fl_active', '1')->get();
      return ResponseBuilder::asSuccess()
        ->withData($province)
        ->withMessage('Data Provinsi Berhasil Didapatkan')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function citiesList($province)
  {
    try {
      $cities = City::where('fl_active', '1')->where('province', $province)->get();
      return ResponseBuilder::asSuccess()
        ->withData($cities)
        ->withMessage('Data Kota Berhasil Didapatkan')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function districtsList($city)
  {
    try {
      $districts = District::where('city', $city)->get();
      return ResponseBuilder::asSuccess()
        ->withData($districts)
        ->withMessage('Data Kecamatan Berhasil Didapatkan')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function villagesList($district)
  {
    try {

      $village = Village::where('district', $district)->get();
      return ResponseBuilder::asSuccess()
        ->withData($village)
        ->withMessage('Data Kelurahan Berhasil Didapatkan')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function villagesAll(Request $request)
  {
    try {

      $villages = Village::with(['district.city.province'])
        ->whereHas('district', function ($query) use ($request) {
          $query->where('name', $request->district_name);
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

  public function getAllLocation(Request $request)
  {
    try {
      $search = $request->search;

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
            ->orWhere('cities.name', 'like', "%$search%");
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
