<?php

namespace App\Http\Controllers\api;

use App\Models\Ledger;
use App\Models\Product;
use App\Enum\HttpResponse;
use Illuminate\Http\Request;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use App\Http\Repositories\BaseRepository;
use App\Models\Branch;
use App\Models\Order;
use App\Models\OrderDetail;
use App\Models\StockProduct;
use Carbon\Carbon;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class LedgerController extends Controller
{
    protected $baseRepository;

    public function __construct(Ledger $ledger)
    {
        $this->baseRepository = new BaseRepository($ledger);
    }

    public function index(Request $request)
    {
        $data = Ledger::with([
            'product:id,uuid,name',
            'branch:id,uuid,name',
            'created_by:id,uuid,name,image',
        ])
            ->when($request->transaction_type, function ($query) use ($request) {
                $query->where('transaction_type', $request->transaction_type);
            })
            ->when($request->branch, function ($query) use ($request) {
                $query->whereRelation('branch', 'uuid', $request->branch);
            })
            ->when($request->product, function ($query) use ($request) {
                $query->whereRelation('product', 'uuid', $request->product);
            })
            ->when($request->created_by, function ($query) use ($request) {
                $query->whereRelation('created_by', 'uuid', $request->created_by);
            })
            ->when($request->search, function ($query) use ($request) {
                $query->where('description', 'LIKE', '%' . $request->search . '%')
                    ->orWhereRelation('branch', 'name', 'LIKE', '%' . $request->search . '%')
                    ->orWhereRelation('product', 'name', 'LIKE', '%' . $request->search . '%')
                    ->orWhereRelation('created_by', 'name', 'LIKE', '%' . $request->search . '%');
            })
            ->when($request->date, function ($query) use ($request) {
                $query->where('date', $request->date);
            })
            ->latest()
            ->paginate($request->per_page ?? 20);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Get Order Successfully")
            ->build();
    }

    public function stockProduct($branch_uuid)
    {
        $branch = Branch::select('id', 'uuid', 'name')->where('uuid', $branch_uuid)->firstOrFail();

        $stock = Product::select('id', 'uuid', 'name', 'price', 'image')
            ->with([
                'stockProduct' => function ($query) use ($branch) {
                    $query->select('id', 'branch_id', 'product_id', 'qty')
                        ->where('branch_id', $branch->id);
                }
            ])
            ->get()
            ->map(function ($product) use ($branch) {

                $sold_today = OrderDetail::whereHas('order', function ($query) use ($branch) {
                    $query->where('branch', Auth::user()->branch)
                        ->whereDate('created_at', now()->toDateString());
                })
                    ->where('product', $product->id)
                    ->sum('qty');

                $product->qty = intval(optional($product->stockProduct->first())->qty ?? 0);
                $product->sold_today = intval($sold_today);

                unset($product->stockProduct);
                return $product;
            });

        $total_stock = $stock->sum('qty');


        $data = [
            'branch' => $branch,
            'stock' => $stock,
            'total_stock' => $total_stock
        ];

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Stock Branch Berhasil Didapatkan")
            ->build();
    }

    public function production(Request $request)
    {
        $requestData = $request->validate([
            'branch_uuid' => 'required|exists:branches,uuid',
            'product_uuid' => 'required|exists:products,uuid',
            'stock_production' => 'required|integer|min:1',
        ]);

        $branch = Branch::select('id')->where('uuid', $request->branch_uuid)->first();
        $product = Product::select('id', 'uuid', 'name')->where('uuid', $request->product_uuid)->first();
        $user = Auth::user();

        $stockProduction = $request->stock_production;

        // UUID produk utama
        $mainProductUuid = '857ebf56-e185-454a-870d-c4de07523aab';

        // UUID produk-produk yang terpengaruh
        $relatedProductUuids = [
            'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
            'b555ae0e-e097-49ff-8965-4d8d1063306c',
            '60071925-5b56-49fb-9891-4120ffbdabff',
            '38c49722-3d34-4eab-b4c9-9f01d991555d',
            '6297e9f7-24f3-4dab-b884-5b51b87f3778',
        ];

        // Kalau yang dikirim adalah produk utama
        if ($product->uuid === $mainProductUuid) {
            // Lakukan proses produksi untuk kelima produk turunan
            $calculated = ($stockProduction * 6) / 6 / 5;
            $autoProductionQty = ceil($calculated);

            foreach ($relatedProductUuids as $relatedUuid) {
                $relatedProduct = Product::where('uuid', $relatedUuid)->first();
                if (!$relatedProduct)
                    continue;

                $calculated = ($stockProduction * 6) / 6 / 5;

                
                $autoProductionQty = ceil($calculated);
                
                if ($relatedUuid === '60071925-5b56-49fb-9891-4120ffbdabff') {
                    $autoProductionQty *= 2;
                }

                $branchStock = StockProduct::where('branch_id', $branch->id)
                    ->where('product_id', $relatedProduct->id)
                    ->first();

                $newStock = $branchStock ? $branchStock->qty + $autoProductionQty : $autoProductionQty;

                StockProduct::updateOrCreate(
                    ['product_id' => $relatedProduct->id, 'branch_id' => $branch->id],
                    ['qty' => $newStock]
                );

                $inLedgerData = [
                    'product' => $relatedProduct->id,
                    'branch_id' => $branch->id,
                    'transaction_type' => 'production',
                    'initial_stock' => $branchStock->qty ?? 0,
                    'amount_stock' => $autoProductionQty,
                    'final_stock' => $newStock,
                    'unit' => 'Pcs',
                    'date' => date('Y-m-d'),
                    'created_by' => $user->id,
                    'description' => "Stok (" . $relatedProduct->name . ") diproduksi otomatis dari produksi produk utama oleh " . $user->name,
                ];

                Ledger::create($inLedgerData);
            }
        }

        // Proses produksi untuk produk utama
        $branchStock = StockProduct::where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->first();

        $newStock = $branchStock ? $branchStock->qty + $stockProduction : $stockProduction;

        StockProduct::updateOrCreate(
            ['product_id' => $product->id, 'branch_id' => $branch->id],
            ['qty' => $newStock]
        );

        $inLedgerData = [
            'product' => $product->id,
            'branch_id' => $branch->id,
            'transaction_type' => 'production',
            'initial_stock' => $branchStock->qty ?? 0,
            'amount_stock' => $stockProduction,
            'final_stock' => $newStock,
            'unit' => 'Pcs',
            'date' => date('Y-m-d'),
            'created_by' => $user->id,
            'description' => "Stok (" . $product->name . ") diproduksi sebanyak " . $stockProduction . " oleh User " . $user->name,
        ];

        Ledger::create($inLedgerData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($requestData)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Tambah Stok berhasil")
            ->build();
    }


    public function branchUpdate(Request $request)
    {
        $requestData = $request->validate([
            'branch_uuid' => 'required|exists:branches,uuid',
            'product_uuid' => 'required|exists:products,uuid',
            'stock_update' => 'required|integer|min:0',
        ]);

        $branch = Branch::select('id', 'name')->where('uuid', $request->branch_uuid)->first();
        $product = Product::select('id', 'uuid', 'price', 'name')->where('uuid', $request->product_uuid)->first();
        $user = Auth::user();

        $adjustment = $requestData['stock_update'];

        // UUID produk utama
        $mainProductUuid = '857ebf56-e185-454a-870d-c4de07523aab';

        // UUID produk-produk yang terpengaruh
        $relatedProductUuids = [
            'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
            'b555ae0e-e097-49ff-8965-4d8d1063306c',
            '60071925-5b56-49fb-9891-4120ffbdabff',
            '38c49722-3d34-4eab-b4c9-9f01d991555d',
            '6297e9f7-24f3-4dab-b884-5b51b87f3778',
        ];

        // Jika yang di-update adalah produk utama
        if ($product->uuid === $mainProductUuid) {
            $calculated = ($adjustment * 6) / 6 / 5;
            $autoAdjustmentQty = ceil($calculated);

            foreach ($relatedProductUuids as $relatedUuid) {
                $relatedProduct = Product::where('uuid', $relatedUuid)->first();
                if (!$relatedProduct)
                    continue;

                $calculated = ($adjustment * 6) / 6 / 5;
                
                $autoAdjustmentQty = ceil($calculated);

                if ($relatedUuid === '60071925-5b56-49fb-9891-4120ffbdabff') {
                    $autoAdjustmentQty *= 2;
                }

                $relatedStock = StockProduct::where('branch_id', $branch->id)
                    ->where('product_id', $relatedProduct->id)
                    ->first();

                $initialQty = $relatedStock->qty ?? 0;

                if ($relatedStock) {
                    $relatedStock->update(['qty' => $autoAdjustmentQty]);
                } else {
                    $relatedStock = StockProduct::create([
                        'branch_id' => $branch->id,
                        'product_id' => $relatedProduct->id,
                        'qty' => $autoAdjustmentQty,
                    ]);
                }

                $inLedgerData = [
                    'product' => $relatedProduct->id,
                    'branch_id' => $branch->id,
                    'transaction_type' => 'adjustment',
                    'initial_stock' => $initialQty,
                    'amount_stock' => $autoAdjustmentQty,
                    'final_stock' => $autoAdjustmentQty,
                    'unit' => 'Pcs',
                    'date' => date('Y-m-d'),
                    'created_by' => $user->id,
                    'description' => "Stok (" . $relatedProduct->name . ") disesuaikan otomatis dari produk utama oleh " . $user->name,
                ];

                Ledger::create($inLedgerData);
            }
        }

        // Proses update untuk produk utama (atau non-utama)
        $branchStock = StockProduct::where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->first();

        $initialQty = $branchStock->qty ?? 0;

        if ($branchStock) {
            $branchStock->update(['qty' => $adjustment]);
        } else {
            $branchStock = StockProduct::create([
                'branch_id' => $branch->id,
                'product_id' => $product->id,
                'qty' => $adjustment,
            ]);
        }

        $inLedgerData = [
            'product' => $product->id,
            'branch_id' => $branch->id,
            'transaction_type' => 'adjustment',
            'initial_stock' => $initialQty,
            'amount_stock' => $adjustment,
            'final_stock' => $adjustment,
            'unit' => 'Pcs',
            'date' => date('Y-m-d'),
            'created_by' => $user->id,
            'description' => "Stok (" . $product->name . ") disesuaikan sebanyak " . $adjustment . " oleh User " . $user->name,
        ];

        Ledger::create($inLedgerData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($branchStock)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Update Stok berhasil")
            ->build();
    }


    public function waste(Request $request)
    {
        $requestData = $request->validate([
            'branch_uuid' => 'required|exists:branches,uuid',
            'product_uuid' => 'required|exists:products,uuid',
            'stock_waste' => 'required|integer|min:1',
        ]);

        $branch = Branch::select('id')->where('uuid', $request->branch_uuid)->first();
        $product = Product::select('id', 'uuid', 'name')->where('uuid', $request->product_uuid)->first();
        $user = Auth::user();

        $stockWaste = $request->stock_waste;

        // UUID produk utama
        $mainProductUuid = '857ebf56-e185-454a-870d-c4de07523aab';

        // UUID produk-produk yang terpengaruh
        $relatedProductUuids = [
            'f2622ddf-1523-47f9-93d7-7c5ea5e7937e',
            'b555ae0e-e097-49ff-8965-4d8d1063306c',
            '60071925-5b56-49fb-9891-4120ffbdabff',
            '38c49722-3d34-4eab-b4c9-9f01d991555d',
            '6297e9f7-24f3-4dab-b884-5b51b87f3778',
        ];

        // Jika produk utama yang dibuang, buang juga produk turunannya
        if ($product->uuid === $mainProductUuid) {
            $calculated = ($stockWaste * 6) / 6 / 5;
            $autoWasteQty = floor($calculated);

            foreach ($relatedProductUuids as $relatedUuid) {
                $relatedProduct = Product::where('uuid', $relatedUuid)->first();
                if (!$relatedProduct)
                    continue;

                $calculated = ($stockWaste * 6) / 6 / 5;

                $autoWasteQty = floor($calculated);

                if ($relatedUuid === '60071925-5b56-49fb-9891-4120ffbdabff') {
                    $autoWasteQty *= 2;
                }

                $relatedStock = StockProduct::where('branch_id', $branch->id)
                    ->where('product_id', $relatedProduct->id)
                    ->first();

                $initialQty = $relatedStock->qty ?? 0;
                $newQty = max(0, $initialQty - $autoWasteQty); // Jangan sampai negatif

                StockProduct::updateOrCreate(
                    ['product_id' => $relatedProduct->id, 'branch_id' => $branch->id],
                    ['qty' => $newQty]
                );

                $inLedgerData = [
                    'product' => $relatedProduct->id,
                    'branch_id' => $branch->id,
                    'transaction_type' => 'waste',
                    'initial_stock' => $initialQty,
                    'amount_stock' => $autoWasteQty,
                    'final_stock' => $newQty,
                    'unit' => 'Pcs',
                    'date' => date('Y-m-d'),
                    'created_by' => $user->id,
                    'description' => "Stok (" . $relatedProduct->name . ") otomatis dibuang dari produk utama oleh " . $user->name,
                ];

                Ledger::create($inLedgerData);
            }
        }

        // Proses waste untuk produk utama (atau lainnya)
        $branchStock = StockProduct::where('branch_id', $branch->id)
            ->where('product_id', $product->id)
            ->first();

        $initialQty = $branchStock->qty ?? 0;
        $newStock = max(0, $initialQty - $stockWaste); // Hindari stok negatif

        StockProduct::updateOrCreate(
            ['product_id' => $product->id, 'branch_id' => $branch->id],
            ['qty' => $newStock]
        );

        $inLedgerData = [
            'product' => $product->id,
            'branch_id' => $branch->id,
            'transaction_type' => 'waste',
            'initial_stock' => $initialQty,
            'amount_stock' => $stockWaste,
            'final_stock' => $newStock,
            'unit' => 'Pcs',
            'date' => date('Y-m-d'),
            'created_by' => $user->id,
            'description' => "Stok (" . $product->name . ") dibuang sebanyak " . $stockWaste . " oleh User " . $user->name,
        ];

        Ledger::create($inLedgerData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($requestData)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Waste Stok berhasil")
            ->build();
    }

    public function show($uuid)
    {
        $ledger = Ledger::where('uuid', $uuid)->with([
            'product:id,uuid,name',
            'branch:id,uuid,name',
            'created_by:id,uuid,name,image',
        ])->first();
        if (!$ledger)
            throw new NotFoundHttpException('Not Found');

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($ledger)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Show Ledger Successfully")
            ->build();
    }

    public function destroy($uuid)
    {
        $ledger = Ledger::where('uuid', $uuid)->first();
        if (!$ledger)
            throw new NotFoundHttpException('Not Found');

        $ledger->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($ledger)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Ledger Berhasil Dihapus")
            ->build();
    }
}
