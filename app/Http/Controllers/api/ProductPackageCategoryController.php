<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\ProductPackageCategory;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class ProductPackageCategoryController extends Controller
{
  public function index()
  {
    $productPackageCategory = ProductPackageCategory::select('id', 'uuid', 'name')
      ->with(['productPackages' => function ($query) {
        $query->select('id', 'product_package_category', 'uuid', 'name', 'price', 'price_adt', 'minimum_adt', 'qty', 'image', 'description')
        ->where('fl_active', '1')    
        ->with([
            'productPackageDetails' => function ($query) {
              $query->select('id', 'product_package_id', 'product_id')
                ->with(['product' => function ($query) {
                  $query->select('id', 'uuid', 'name', 'price');
                }]);
            }
          ]);
      }])->get();

    $data = $productPackageCategory->toArray();

    $newProductDetail = [
      "id" => 3,
      "product_package_id" => 1,
      "product_id" => 5,
      "product" => [
        "id" => 5,
        "uuid" => "60071925-5b56-49fb-9891-4120ffbdabff",
        "name" => "Roti Sobek Kabocha",
        "price" => "65000"
      ]
    ];

    foreach ($data as &$category) {
      foreach ($category["product_packages"] as &$package) {
        if ($package["id"] == 1) {
          $package["product_package_details"][] = $newProductDetail;
        }
      }
    }

    return ResponseBuilder::asSuccess()
      ->withData(["items" => $data])
      ->build();
  }


  public function store(Request $request)
  {
    $validatedData = $request->validate([
      'name' => 'required|string|max:255',
    ]);

    try {
      $productPackageCategory = ProductPackageCategory::create($validatedData);

      return ResponseBuilder::asSuccess()
        ->withData($productPackageCategory)
        ->withMessage('Product Package Category created successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function show(ProductPackageCategory $productPackageCategory)
  {
    $productPackageCategory->load(['productPackages' => function ($query) {
      $query->select('id', 'product_package_category', 'uuid', 'name', 'price')
        ->with(['productPackageDetails' => function ($query) {
          $query->select('id', 'product_package_id', 'product_id')
            ->with(['product' => function ($query) {
              $query->select('id', 'uuid', 'name', 'price');
            }]);
        }]);
    }]);

    return ResponseBuilder::asSuccess()
      ->withData($productPackageCategory)
      ->build();
  }

  public function update(Request $request, ProductPackageCategory $productPackageCategory)
  {
    $validatedData = $request->validate([
      'name' => 'required|string|max:255',
    ]);

    try {
      $productPackageCategory->name = $validatedData['name'];
      $productPackageCategory->save();

      return ResponseBuilder::asSuccess()
        ->withData($productPackageCategory)
        ->withMessage('Product Package Category updated successfully')
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function destroy(ProductPackageCategory $productPackageCategory)
  {
    try {
      $productPackageCategory->delete();

      return ResponseBuilder::asSuccess()
        ->withMessage('Product Package Category deleted successfully')
        ->withData($productPackageCategory)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }
}
