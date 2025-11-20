<?php

use App\Http\Controllers\api\AuthenticateController;
use App\Http\Controllers\api\BranchController;
use App\Http\Controllers\api\ConfirmOrderController;
use App\Http\Controllers\api\CustomerAddressController;
use App\Http\Controllers\api\CustomerController;
use App\Http\Controllers\api\LandingPageController;
use App\Http\Controllers\api\LedgerController;
use App\Http\Controllers\api\OrderController;
use App\Http\Controllers\api\OrderDeliveryController;
use App\Http\Controllers\api\PaymentMethodController;
use App\Http\Controllers\api\ProductCategoryController;
use App\Http\Controllers\api\ProductController;
use App\Http\Controllers\api\RoleController;
use App\Http\Controllers\api\VoucherController;
use App\Http\Controllers\api\ProductPackageController;
use App\Http\Controllers\api\ProductPackageDetailController;
use App\Http\Controllers\api\ProductPackageCategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DashboardRevenueController;
use App\Http\Controllers\UserController;
use App\Models\CustomerAddress;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
  return $request->user();
})->middleware('auth:sanctum');


Route::prefix('v1')->group(function () {
  Route::post('/login', [AuthenticateController::class, 'store'])->name('login');
  Route::post('/login/request-otp', [AuthenticateController::class, 'requestOTP']);
  Route::post('/login/validate-otp', [AuthenticateController::class, 'validateOTP']);
  Route::delete('/logout', [AuthenticateController::class, 'destroy'])->middleware('auth:sanctum');

  Route::match(['GET', 'POST'], 'fcapi', [LandingPageController::class, 'fcapi']);
  Route::match(['GET', 'POST'], 'purchase', [ConfirmOrderController::class, 'purchase']);

  Route::prefix('app')->middleware('auth:sanctum')->group(function () {
    Route::prefix('master-data')->group(function () {
      Route::apiResource('branch', BranchController::class);
      Route::apiResource('role', RoleController::class);
      Route::apiResource('product-category', ProductCategoryController::class);
      Route::apiResource('payment-method', PaymentMethodController::class);
      Route::apiResource('product-package-categories', ProductPackageCategoryController::class);
      Route::apiResource('product-package', ProductPackageController::class);
      Route::apiResource('product-package-detail', ProductPackageDetailController::class);
      Route::apiResource('product', ProductController::class);
      Route::get('product-all', [ProductController::class, 'indexAll']);
    });
    Route::apiResource('user', UserController::class);
    Route::prefix('user')->group(function () {
      Route::post('change-password/{user_uuid}', [UserController::class, 'changePassword']);
      Route::post('edit/{user_uuid}', [UserController::class, 'update']);
      Route::get('product-all', [ProductController::class, 'indexAll']);
    });

    Route::apiResource('customer', CustomerController::class);
    Route::apiResource('customer-address', CustomerAddressController::class);
    Route::prefix('address')->group(function () {
      Route::get('provinces-list', [CustomerAddressController::class, 'provincesList']);
      Route::get('cities-list/{province}', [CustomerAddressController::class, 'citiesList']);
      Route::get('districts-list/{city}', [CustomerAddressController::class, 'districtsList']);
      Route::get('villages-list/{district}', [CustomerAddressController::class, 'villagesList']);
      Route::post('villages-all', [CustomerAddressController::class, 'villagesAll']);
    });
    Route::apiResource('voucher', VoucherController::class);

    Route::apiResource('stock', LedgerController::class);
    Route::prefix('stock')->group(function () {
      Route::get('branch/{branch_uuid}', [LedgerController::class, 'stockProduct']);
      Route::post('production', [LedgerController::class, 'production']);
      Route::post('branch-update', [LedgerController::class, 'branchUpdate']);
      Route::post('waste', [LedgerController::class, 'waste']);
    });

    Route::apiResource('order', OrderController::class);
    Route::prefix('order')->group(function () {
      Route::post('first-order', [OrderController::class, 'firstOrder']);
      Route::post('repeat-order', [OrderController::class, 'repeatOrder']);
      Route::post('redeem-voucher', [OrderController::class, 'redeem_voucher']);
      Route::post('request-delete/{order_uuid}', [OrderController::class, 'requestDelete']);
    });

    Route::prefix('dashboard')->group(function () {});

    Route::prefix('dashboard')->group(function () {
      Route::get('product-all', [DashboardController::class, 'productAll']);
      Route::apiResource('production-target', DashboardController::class);
    });

    Route::prefix('dashboard-revenue')->group(function () {
      Route::post('grafik-team', [DashboardRevenueController::class, 'grafikTeam']);
      Route::post('grafik-revenue', [DashboardRevenueController::class, 'grafikRevenue']);
    });
  });

  Route::prefix('confirm-order')->group(function () {
    Route::get('/show/{order_uuid}', [ConfirmOrderController::class, 'show']);
    Route::get('{order_uuid}/customer', [ConfirmOrderController::class, 'getCustomer']);
    Route::put('{order_uuid}/update-customer', [ConfirmOrderController::class, 'updateCustomer']);
    Route::get('{order_uuid}/order-package', [ConfirmOrderController::class, 'getOrderPackage']);
    Route::put('{order_uuid}/update-order-package', [ConfirmOrderController::class, 'updateOrderPackage']);
    Route::put('/update-package', [ConfirmOrderController::class, 'updatePackage']);
    Route::get('{order_uuid}/payment', [ConfirmOrderController::class, 'getPayment']);
    Route::put('{order_uuid}/update-payment', [ConfirmOrderController::class, 'updatePayment']);
    Route::get('{order_uuid}/customer-address', [ConfirmOrderController::class, 'getAddressByIdCustomer']);
    Route::post('/customer-address', [ConfirmOrderController::class, 'createOrUpdateCustomerAddress']);
    Route::delete('{uuid}/customer-address', [ConfirmOrderController::class, 'deleteAddress']);
    Route::get('/provinces', [ConfirmOrderController::class, 'getProvinces']);
    Route::get('/cities/{province_id}', [ConfirmOrderController::class, 'getCitiesByProvince']);
    Route::get('/districts/{city_id}', [ConfirmOrderController::class, 'getDistrictsByCity']);
    Route::get('/villages/{district_id}', [ConfirmOrderController::class, 'getVillagesByDistrict']);
    Route::post('/get-all-location', [ConfirmOrderController::class, 'getAllLocation']);
  });

  Route::apiResource('order-delivery', OrderDeliveryController::class);
  Route::prefix('order-delivery')->group(function () {
    Route::get('{production_code}/detail', [OrderDeliveryController::class, 'getDetail']);
    Route::post('{production_code}/print-labels', [OrderDeliveryController::class, 'printLabels']);
    Route::post('{barcode}/print-label', [OrderDeliveryController::class, 'printLabel']);
  });
});
