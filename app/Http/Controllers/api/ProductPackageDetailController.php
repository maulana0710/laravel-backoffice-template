<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\ProductPackageDetail;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ProductPackageDetailController extends Controller {
  public function index() {
    try{
      $productPackageDetails = ProductPackageDetail::with('product', 'productPackage')->get();
      return ResponseBuilder::asSuccess()
        ->withData($productPackageDetails)
        ->build();
    }catch(\Throwable $th){
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function store(Request $request) {
    $validatedData = $request->validate([
      'product_package_id' => 'required|exists:product_packages,id',
      'product_id' => 'required|exists:products,id',
    ]);

    try{
      $productPackageDetail = ProductPackageDetail::create($validatedData);
      $productPackageDetail->load('product', 'productPackage');
      return ResponseBuilder::asSuccess()
        ->withData($productPackageDetail)
        ->withMessage('Product Package Detail created successfully')
        ->build();
    }catch(\Throwable $th){
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function show(ProductPackageDetail $productPackageDetail) {
    $productPackageDetail->load('product', 'productPackage');
    return ResponseBuilder::asSuccess()
      ->withData($productPackageDetail)
      ->build();
  }

  public function update(Request $request, ProductPackageDetail $productPackageDetail) {
    $validatedData = $request->validate([
      'product_package_id' => 'required|exists:product_packages,id',
      'product_id' => 'required|exists:products,id',
    ]);

    try{
      $productPackageDetail->update($validatedData);
      $productPackageDetail->load('product', 'productPackage');
      return ResponseBuilder::asSuccess()
        ->withData($productPackageDetail)
        ->withMessage('Product Package Detail updated successfully')
        ->build();
    }catch(\Throwable $th){
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function destroy(ProductPackageDetail $productPackageDetail) {
    try{
      $productPackageDetail->delete();
      return ResponseBuilder::asSuccess()
        ->withMessage('Product Package Detail deleted successfully')
        ->withData($productPackageDetail)
        ->build();
    }catch(\Throwable $th){
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }
}
