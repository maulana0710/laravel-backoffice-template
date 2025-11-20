<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Http\Repositories\BaseRepository;
use App\Models\ProductCategory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class ProductCategoryController extends Controller
{
    protected $baseRepository;

    public function __construct(ProductCategory $productCategory)
    {
        $this->baseRepository = new BaseRepository($productCategory);
    }

    public function index(Request $request)
    {
        $where = null;

        $sort_column = $request->input('sort_column', 'id');
        $sort_order = $request->input('sort_order', 'ASC');
        $search_column = $request->input('search_column');
        $search_value = $request->input('search_value');
        $page = $request->input('page', 1);
        $per_page = $request->input('per_page', 120);

        $productCategory = $this->baseRepository->getAllData(
            $where,
            $sort_column,
            $sort_order,
            $search_column,
            $search_value,
            $page,
            $per_page,
        );

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($productCategory)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Get Product Category Successfully")
            ->build();
    }

    public function store(Request $request)
    {

        $requestData = $request->validate([
            'name' => 'required|string|max:255'
        ]);

        $data = ProductCategory::create($requestData);
        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Create Product Category Successfully")
            ->build();
    }


    public function show($uuid)
    {
        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData(ProductCategory::where('uuid', $uuid)->first())
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Show Product Category Successfully")
            ->build();
    }


    public function update(Request $request, $uuid)
    {

        $requestData = $request->validate([
            'name' => 'required|string|max:255',
        ]);

        $productCategory = ProductCategory::where('uuid', $uuid)->first();

        if (!$productCategory) throw new NotFoundHttpException('Not Found');

        $productCategory->update($requestData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($productCategory)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Update Producta Category Successfully")
            ->build();
    }


    public function destroy($uuid)
    {
        $productCategory = ProductCategory::where('uuid', $uuid)->first();

        if (!$productCategory) throw new NotFoundHttpException('Not Found');
        $productCategory->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($productCategory)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Delete Product Category Successfully")
            ->build();
    }
}
