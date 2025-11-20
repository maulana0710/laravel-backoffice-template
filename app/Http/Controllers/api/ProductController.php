<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Http\Repositories\BaseRepository;
use App\Models\Ledger;
use App\Models\Product;
use App\Models\ProductCategory;
use App\Models\ProductPackage;
use App\Services\UploadFileService;
use Illuminate\Contracts\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Validator;

class ProductController extends Controller
{
    protected $baseRepository;

    public function __construct(Product $product)
    {
        $this->baseRepository = new BaseRepository($product);
    }

    // public function index(Request $request)
    // {
    //     $product = Product::with('stockProduct:qty,product_id,branch_id', 'ProductCategory:id,uuid,name')
    //         ->whereRelation('stockProduct', 'branch_id', Auth::user()->branch)
    //         ->get();
    //     $total_stock = $product->sum(function ($product) {
    //         return $product->stockProduct->where('branch_id', Auth::user()->branch)->sum('qty') ?? 0;
    //     });

    //     return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
    //         ->withData([
    //             'products' => $product,
    //             'total_stock' => $total_stock ?? 0
    //         ])
    //         ->withHttpCode(HttpResponse::HTTP_OK)
    //         ->withMessage("Get Product Successfully")
    //         ->build();
    // }
    public function index(Request $request)
    {
        try {
            $products = Product::select(
                'id',
                'uuid',
                'name',
                'potongan',
                'description',
                'catatan',
                'image',
                'price',
                'fl_active',
        'product_package',
                'product_category',
                'created_at',
                'updated_at',
            )
                ->with([
                    'productCategory:id,name'
                ])
                ->paginate($request->per_page ?? 10);

            // Mengubah category_id menjadi category_name
            $products->getCollection()->transform(function ($product) {
                $product->category_name = $product->productCategory ? $product->productCategory->name : null;
                unset($product->productCategory); // Hapus relasi agar response lebih rapi
                return $product;
            });

            return ResponseBuilder::asSuccess()
                ->withData($products)
                ->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)
                ->withMessage($th->getMessage())
                ->build();
        }
    }

    public function indexAll(Request $request)
    {
        try {
            $products = Product::select(
                'id',
                'uuid',
                'name',
                'potongan',
                'description',
                'catatan',
                'image',
                'price',
                'fl_active',
        'product_package',
                'product_category',
                'created_at',
                'updated_at',
            )
                ->with(['productCategory:id,name'])
                ->get();

            $products->transform(function ($product) {
                $product->category_name = $product->productCategory ? $product->productCategory->name : null;
                unset($product->productCategory);
                return $product;
            });

            return ResponseBuilder::asSuccess()->withData($products)->build();
        } catch (\Throwable $th) {
            return ResponseBuilder::asError(500)->withMessage($th->getMessage())->build();
        }
    }

    public function store(Request $request)
    {
        $requestData = $request->validate([
            'name' => 'required|string|max:255',
            'catatan' => 'required|string',
            'image' => 'nullable|file|mimes:jpg,png,jpeg',
            'description' => 'required|string',
            'potongan' => 'required|string|max:255',
            'price' => 'required|string|max:255',
            'fl_active' => 'nullable|boolean',
      'product_package' => 'required|exists:product_packages,uuid',
            'product_category' => 'required|exists:product_categories,uuid',
        ]);

        if ($request->hasFile('image')) {
            $fileName = UploadFileService::upload($request->image, 'product');
            $requestData['image'] = $fileName;
        }

    $productPackage = ProductPackage::select('id')->where('uuid', $request->product_package)->first();
        $productCategory = ProductCategory::select('id')->where('uuid', $request->product_category)->first();

    $requestData['product_package'] = $productPackage->id;
        $requestData['product_category'] = $productCategory->id;

        $data = Product::create($requestData);
        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Create Product Successfully")
            ->build();
    }


    public function show($uuid)
    {
        $product = Product::where('uuid', $uuid)->with('productCategory')->first();

        if (!$product)
            throw new NotFoundHttpException('Not Found');

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($product)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Show Product Successfully")
            ->build();
    }


    public function update(Request $request, $uuid)
    {

        $product = Product::with(
            'ProductCategory:id,uuid,name',
        )->where('uuid', $uuid)->firstOrFail();

        if (!$product)
            throw new NotFoundHttpException('Not Found');


        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'catatan' => 'required|string',
            'description' => 'required|string',
            'potongan' => 'required|string|max:255',
            'price' => 'required|string|max:255',
            'fl_active' => 'nullable|boolean',
      'product_package' => 'required|exists:product_packages,uuid',
            'product_category' => 'nullable|exists:product_categories,uuid',
            'image' => $request->hasFile('image') ? 'file|mimes:jpg,png,jpeg|max:2048' : 'nullable',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => "Validation failed",
                'data' => $validator->errors(),
            ], 400);
        }

        $requestData = [
            'name' => $request->input('name'),
            'catatan' => $request->input('catatan'),
            'description' => $request->input('description'),
            'potongan' => $request->input('potongan'),
            'price' => $request->input('price'),
            'fl_active' => $request->input('fl_active', true),
        ];

        if ($request->file('image')) {
            UploadFileService::remove($product->image);
            $fileName = UploadFileService::upload($request->image, 'product');
            $requestData['image'] = $fileName;
        }

    $productPackage = ProductPackage::select('id')->where('uuid', $request->product_package)->first();
    $requestData['product_package'] = $productPackage->id;

        if ($request->product_category) {
            $productCategory = ProductCategory::select('id')->where('uuid', $request->product_category)->first();
            $requestData['product_category'] = $productCategory->id;
        }

        $product->update($requestData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($product)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Update Product Successfully")
            ->build();
    }


    public function destroy($uuid)
    {
        $product = Product::where('uuid', $uuid)->first();

        if (!$product)
            throw new NotFoundHttpException('Not Found');

        $product->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($product)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Delete Product Successfully")
            ->build();
    }
}
