<?php

namespace App\Http\Controllers;

use App\Enum\HttpResponse;
use App\Models\OrderDetail;
use App\Models\Product;
use App\Models\ProductionTarget;
use DB;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class DashboardController extends Controller
{
    public function productAll(Request $request)
    {
        $first_date = $request->first_date;
        $last_date = $request->last_date;

        // Ambil data order detail
        $orderData = OrderDetail::select(
            'products.id',
            'products.name',
            'products.product_package',
            'order_details.product',
            'order_details.tanggal',
            DB::raw('SUM(order_details.qty) as total')
        )
            ->leftJoin('products', 'products.id', '=', 'order_details.product')
            ->whereBetween('order_details.tanggal', [$first_date, $last_date])
            ->groupBy('order_details.product', 'order_details.tanggal', 'products.id', 'products.name', 'products.product_package')
            ->get();

        // Ambil data production target
        $targetData = ProductionTarget::select(
            'production_date as tanggal',
            'product',
            'target_qty'
        )
            ->whereBetween('production_date', [$first_date, $last_date])
            ->get();

        // Gabungkan data target_qty ke orderData
        $merged = $orderData->map(function ($item) use ($targetData) {
            $target = $targetData->firstWhere(function ($t) use ($item) {
                return $t->product == $item->id && $t->tanggal == $item->tanggal;
            });

            $item->target_qty = $target?->target_qty ?? 0;
            return $item;
        });

        // Tambahkan data dari production_targets yang belum ada di order detail
        $existingKeys = $merged->map(fn($item) => $item->id . '_' . $item->tanggal)->toArray();

        $missingTargets = $targetData->filter(function ($target) use ($existingKeys) {
            $key = $target->product . '_' . $target->tanggal;
            return !in_array($key, $existingKeys);
        })->map(function ($target) {
            $product = Product::find($target->product);

            if (!$product)
                return null;

            return (object) [
                'id' => $product->id,
                'name' => $product->name,
                'product_package' => $product->product_package,
                'product' => $product->id,
                'tanggal' => $target->tanggal,
                'total' => $target->target_qty,
                'target_qty' => $target->target_qty,
            ];
        })->filter();

        // Gabungkan hasilnya
        $merged = $merged->concat($missingTargets);

        // Ambil total produk 24 per tanggal
        $totalsByDate = $merged->where('id', 24)->keyBy('tanggal');

        // Buat pasangan produk [target => yang ditambahkan]
        $pairing = [
            3 => 19,
            4 => 20,
            5 => 21,
            6 => 22,
            7 => 23,
        ];

        // Update total dan pairing
        $merged = $merged->map(function ($item) use ($totalsByDate, $pairing, $merged) {
            if ($item->product_package == 1 && in_array($item->id, [3, 4, 5, 6, 7])) {
                $product24 = $totalsByDate[$item->tanggal] ?? null;
                $total24 = $product24?->total ?? 0;
                $calculated = ($total24 * 6) / 6 / 5;
                $item->total = ceil($calculated);
                if ($item->id == 5 && $total24 >= 1) {
                    $item->total *= 2;
                }
            }

            // Tambahkan pairing
            if (array_key_exists($item->id, $pairing)) {
                $pairedId = $pairing[$item->id];
                $pairedItem = $merged->firstWhere(function ($d) use ($pairedId, $item) {
                    return $d->id == $pairedId && $d->tanggal == $item->tanggal;
                });

                if ($pairedItem) {
                    $item->total += $pairedItem->total;
                }
            }

            // Gabungkan total akhir dengan target_qty
            if ($item->total !== $item->target_qty || $item->total == 0) {
                $item->total += $item->target_qty;
            }            

            unset($item->target_qty);
            return $item;
        });

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($merged)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Get Data Successfully")
            ->build();
    }


    public function store(Request $request)
    {
        try {
            // Validasi input dengan UUID, bukan ID
            $validated = $request->validate([
                'product' => 'required|exists:products,uuid',
                'production_date' => 'required|date',
                'target_qty' => 'required|integer|min:1',
            ]);

            // Cari ID dari UUID
            $product = Product::where('uuid', $validated['product'])->first();

            if (!$product) {
                return ResponseBuilder::asError(HttpResponse::HTTP_NOT_FOUND)
                    ->withMessage("Produk tidak ditemukan")
                    ->build();
            }

            // Siapkan data untuk disimpan
            $requestData = [
                'product' => $product->id,
                'production_date' => $validated['production_date'],
                'target_qty' => $validated['target_qty'],
            ];

            // Simpan ke tabel ProductionTarget
            $data = ProductionTarget::create($requestData);

            return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
                ->withData($data)
                ->withHttpCode(HttpResponse::HTTP_CREATED)
                ->withMessage("Target produksi berhasil disimpan")
                ->build();
        } catch (\Exception $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withMessage("Terjadi kesalahan saat menyimpan target produksi")
                ->build();
        }
    }

}
