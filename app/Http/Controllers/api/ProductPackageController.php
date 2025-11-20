<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\ProductPackage;
use App\Models\ProductPackageCategory;
use App\Services\UploadFileService;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ProductPackageController extends Controller {
  public function index() {
    try {
      $productPackages = ProductPackage::select('id', 'uuid', 'name', 'qty', 'image', 'description', 'price', 'price_adt', 'product_package_category')
        ->with(['productPackageCategories:id,uuid,name', 'productPackageDetails:id,product_package_id,product_id', 'productPackageDetails.product:id,uuid,name,potongan,description,catatan,image,price'])
        ->get();

      return ResponseBuilder::asSuccess()
        ->withData($productPackages)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }


  public function store(Request $request) {
    $validatedData = $request->validate([
      'name' => 'required|string|max:255',
      'qty' => 'required|integer|min:1',
      'image' => 'nullable|file|mimes:jpg,png,jpeg',
      'description' => 'nullable|string',
      'price' => 'required|string|max:255',
      'product_package_category' => 'required|exists:product_package_categories,uuid',
    ]);

    try{
      $imagePath = $request->hasFile('image') ? UploadFileService::upload($request->image, 'product-package') : null;

      $productPackage = ProductPackage::create([
        'name' => $validatedData['name'],
        'qty' => $validatedData['qty'],
        'image' => $imagePath,
        'description' => $validatedData['description'] ?? null,
        'price' => $validatedData['price'],
        'product_package_category' => ProductPackageCategory::select('id')->where('uuid', $request->product_package_category)->first()->id,
      ]);

      return ResponseBuilder::asSuccess()
        ->withData($productPackage)
        ->withMessage('Product Package created successfully')
        ->build();
    }catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function show(ProductPackage $productPackage) {
    $productPackage->load(['productPackageCategories:id,uuid,name', 'productPackageDetails:id,product_package_id,product_id', 'productPackageDetails.product:id,uuid,name,potongan,description,catatan,image,price']);

    return ResponseBuilder::asSuccess()
      ->withData($productPackage)
      ->build();
  }

  public function update(Request $request, ProductPackage $productPackage) {
    $validatedData = $request->validate([
      'name' => 'required|string|max:255',
      'qty' => 'required|integer|min:1',
      'image' => 'nullable|file|mimes:jpg,png,jpeg|max:2048',
      'description' => 'nullable|string',
      'price' => 'required|string|max:255',
      'product_package_category' => 'required|exists:product_package_categories,uuid',
    ]);

    try {
      if ($request->hasFile('image')) {
        UploadFileService::remove($productPackage->image);
        $imagePath = UploadFileService::upload($request->image, 'product-package');
        $productPackage->image = $imagePath;
      }

      $productPackage->name = $validatedData['name'];
      $productPackage->qty = $validatedData['qty'];
      $productPackage->description = $validatedData['description'] ?? null;
      $productPackage->price = $validatedData['price'];
      $productPackage->product_package_category = ProductPackageCategory::select('id')->where('uuid', $request->product_package_category)->first()->id;
      $productPackage->save();

      return ResponseBuilder::asSuccess()
        ->withData($productPackage)
        ->withMessage('Product Package updated successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function destroy(ProductPackage $productPackage) {
    try{
      $productPackage->delete();

      return ResponseBuilder::asSuccess()
        ->withMessage('Product Package deleted successfully')
        ->withData($productPackage)
        ->build();
    }catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }
}
