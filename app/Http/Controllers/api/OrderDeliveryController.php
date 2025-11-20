<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\OrderDeliveryDetail;
use App\Models\OrderDeliveryHead;
use App\Models\OrderHead;
use App\Models\ProductPackageDetail;
use DB;
use Illuminate\Http\Request;
use Log;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use TCPDF;

class OrderDeliveryController extends Controller
{
  /**
   * Display a listing of the resource.
   */
  public function index(Request $request)
  {
    try {
      $search = $request->search;

      $orderDeliveryHead = OrderDeliveryHead::with('branch:id,uuid,name')
        ->select('id', 'branch_id', 'delivery_date', 'production_code')
        ->when($search, function ($query) use ($search) {
          $query->where('delivery_date', 'like', '%' . $search . '%');
        })
        ->paginate($request->per_page ?? 10);

      return ResponseBuilder::asSuccess()
        ->withMessage('Order Delivery Head found successfully')
        ->withData($orderDeliveryHead)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function store(Request $request)
  {
    try {
      DB::beginTransaction();
      $validatedData = $request->validate([
        'branch_uuid' => 'required|exists:branches,uuid',
        'delivery_date' => 'required|date',
      ]);

      $branch = Branch::where('uuid', $validatedData['branch_uuid'])->first();
      $productionCode = 'FB' . $branch->id . date('Ymdhis');

      $orderDeliveryHead = OrderDeliveryHead::create([
        'branch_id' => $branch->id,
        'delivery_date' => $validatedData['delivery_date'],
        'production_code' => $productionCode
      ]);

      $orders = Order::where('status', 'success')
        ->where('branch', $branch->id)
        ->where('delivery_date', $validatedData['delivery_date'])
        ->get();

      if ($orders->isEmpty()) {
        DB::rollBack();
        return ResponseBuilder::asError(404)
          ->withMessage('Order not found')
          ->build();
      }

      foreach ($orders as $order) {
        $orderDeliveryDetail = OrderDeliveryDetail::create([
          'barcode' => $order->id,
          'product_package' => null,
          'custom_request' => null,
          'delivery_date' => $validatedData['delivery_date'],
          'delivered_time' => $order->delivered_time,
          'split_box' => $order->split_box,
          'branch_id' => $branch->id,
          'production_code' => $orderDeliveryHead->production_code,
          'customer' => $order->customer,
          'address_id' => $order->address_id,
          'address' => $order->address,
          'printed' => $order->printed
        ]);

        $order->update(['production_code' => $orderDeliveryHead->production_code]);

        if (!$orderDeliveryDetail) {
          DB::rollBack();
          return ResponseBuilder::asError(500)
            ->withMessage('Order Delivery Detail not created')
            ->build();
        }
      }

      DB::commit();

      Log::channel('order')->info("Order Delivery Head created successfully" . date('Y-m-d H:i:s'));

      return ResponseBuilder::asSuccess()
        ->withData($orderDeliveryHead)
        ->withMessage('Order Delivery Head created successfully')
        ->build();
    } catch (\Throwable $th) {
      DB::rollBack();
      Log::channel('order')->error($th->getMessage());
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function show($productionCode)
  {
    $orderDeliveryHead = OrderDeliveryHead::with('branch:id,uuid,name')
      ->select('id', 'branch_id', 'delivery_date', 'production_code')
      ->where('production_code', $productionCode)
      ->first();

    if (!$orderDeliveryHead) {
      return ResponseBuilder::asError(404)
        ->withMessage('Order Delivery Head not found')
        ->build();
    }

    return ResponseBuilder::asSuccess()
      ->withMessage('Order Delivery Head found successfully')
      ->withData($orderDeliveryHead)
      ->build();
  }

  public function destroy($productionCode)
  {
    try {
      DB::beginTransaction();

      $orderDeliveryHead = OrderDeliveryHead::where('production_code', $productionCode)->firstOrFail();

      OrderDeliveryDetail::where('production_code', $productionCode)->delete();

      OrderHead::where('production_code', $productionCode)->update(['production_code' => null]);

      $orderDeliveryHead->delete();

      DB::commit();

      return ResponseBuilder::asSuccess()
        ->withMessage('Order Delivery Head deleted successfully')
        ->build();
    } catch (\Throwable $th) {
      DB::rollBack();
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function getDetail($productionCode, Request $request)
  {
    try {
      $perPage = $request->query('per_page', 10);
      $page = $request->query('page', 1);
      $printed = $request->query('printed');

      $query = OrderDeliveryDetail::with('packages:id,uuid,name,description,price,price_adt,qty', 'customers:id,uuid,name,phone,email,dob,gender')
        ->where('production_code', $productionCode)
        ->select('id', 'barcode', 'product_package', 'custom_request', 'delivery_date', 'delivered_time', 'split_box', 'customer', 'address_id', 'address', 'printed');

      // Hanya tambahkan where clause untuk 'printed' jika parameter 'printed' ada dalam request
      if ($printed !== null) {
        $query->where('printed', $printed);
      }

      $orderDeliveryDetail = $query->paginate($perPage, ['*'], 'page', $page);

      if ($orderDeliveryDetail->isEmpty()) {
        return ResponseBuilder::asError(404)
          ->withMessage('Order Delivery Detail not found')
          ->build();
      }

      return ResponseBuilder::asSuccess()
        ->withMessage('Order Delivery Detail found successfully')
        ->withData($orderDeliveryDetail)
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  /**
   * Print a label for a specific order delivery detail by barcode
   *
   * @param string $barcode The barcode of the order delivery detail
   * @return \Illuminate\Http\Response
   */
  public function printLabel($barcode)
  {
    try {
      $deliveryDetail = OrderDeliveryDetail::where('barcode', $barcode)
        ->select('id', 'barcode', 'product_package', 'custom_request', 'delivery_date', 'branch_id', 'production_code', 'customer', 'address_id', 'address')
        ->first();

      if (!$deliveryDetail) {
        return ResponseBuilder::asError(404)->withMessage('Order delivery detail not found')->build();
      }

      $order = Order::with('deliveryMethod')
        ->where('id', $deliveryDetail->barcode)
        ->first();

      if (!$order) {
        return ResponseBuilder::asError(404)->withMessage('Order not found')->build();
      }

      $orderHeads = OrderHead::with('productPackages')
        ->where('order_id', $order->id)
        ->get();

      $customer = DB::table('customers')
        ->where('id', $deliveryDetail->customer)
        ->select('id', 'name', 'phone')
        ->first();

      $addressCustomer = CustomerAddress::with('city:id,name')
        ->where('id', $deliveryDetail->address_id)
        ->first();

      $splitBoxText = $order->split_box == 1 ? 'Pisah Box' : 'Gabung Box';

      $pdf = new TCPDF();
      $pdf->setTitle('Order Delivery Label');
      $pdf->setMargins(1, 1, 1);
      $pdf->setFont('helvetica', '', 8);
      $pdf->setAutoPageBreak(FALSE, 1);

      $style = array(
        'position' => 'R',
        'align' => 'C',
        'stretch' => false,
        'fitwidth' => true,
        'cellfitalign' => '',
        'border' => false,
        'hpadding' => 'auto',
        'vpadding' => 'auto',
        'fgcolor' => array(0, 0, 0),
        'bgcolor' => false,
        'text' => true,
        'font' => 'helvetica',
        'fontsize' => 8,
        'stretchtext' => 4
      );

      $complex_cell_border = array(
        'B' => array('width' => 0.2, 'color' => array(0, 0, 0), 'dash' => 0, 'cap' => 'square'),
      );

      $order->update(['printed' => 1]);
      $deliveryDetail->update(['printed' => 1]);

      $pdf->AddPage('P', array(100, 78));
      $deliveryMethod = $order->deliveryMethod ? $order->deliveryMethod->name : '-';
      $packageGroups = $orderHeads->groupBy('product_package');

      $pdf->Image('../public/img/logo.png', '', 2, 10, 10, '', '', '', false, 300, 'C', false, false, 0, false, false, false);
      $pdf->Cell(75, 3, '1', 0, false, 'R', 0, '', 0, false, 'T', 'M');
      $pdf->setY(13);

      $pdf->SetFont('helvetica', 'B', 6);
      $pdf->Cell(76, 1, '', $complex_cell_border, '', 'C');
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 7);
      $pdf->Cell(76, 3, $deliveryDetail->production_code . '/' . $deliveryDetail->id . '/' . date('d-m-Y', strtotime($deliveryDetail->delivery_date)), $complex_cell_border, '', 'C');
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 10);
      $pdf->Cell(76, 5, 'NAMA : ', $complex_cell_border, '', 'L');
      $pdf->SetX(15);
      $pdf->Cell(76, 5, $customer ? $customer->name : '-', 0);
      $pdf->ln();

      $pdf->setFont('helvetica', 'B', 7);
      $pdf->Cell(76, 1, 'ALAMAT : ', '', 'L');
      $pdf->setFont('helvetica', '', 7);
      $pdf->SetY(24);
      $pdf->SetX(15);
      $pdf->MultiCell(65, 10, $deliveryDetail->address, 0, 'L', false, 1, '', '', true, 0, false, true, 10, 'T');
      $pdf->Cell(76, 1, '', $complex_cell_border, '', 'L');
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 8);
      $pdf->Cell(76, 5, 'NO TELP : ', $complex_cell_border);
      $pdf->SetFont('helvetica', '', 7);
      $pdf->SetX(16);
      $pdf->Cell(76, 5, $customer ? $customer->phone : '-', 0);
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 8);
      $pdf->Cell(76, 5, 'TANGGAL KIRIM : ', $complex_cell_border);
      $pdf->SetFont('helvetica', '', 7);
      $pdf->SetX(26);
      $pdf->Cell(76, 5, $order->delivery_date, 0);
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 8);
      $pdf->Cell(76, 5, 'WAKTU SAMPAI PUKUL : ', $complex_cell_border);
      $pdf->SetFont('helvetica', '', 7);
      $pdf->SetX(36);
      $pdf->Cell(76, 5, $order->delivered_time !== null ? $order->delivered_time : '-', 0);
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 7);
      $pdf->Cell(15, 3, 'PESANAN : ', 0, 0, 'L');
      $pdf->ln(3);

      $pdf->SetFont('helvetica', 'B', 10);

      if ($packageGroups->isNotEmpty()) {
        $displayedPackages = 0;
        foreach ($packageGroups as $packageId => $packageHeads) {
          if ($displayedPackages >= 8)
            break;

          $firstOrderHead = $packageHeads->first();
          $package = $firstOrderHead ? $firstOrderHead->productPackages : null;

          if ($package) {
            $packageCount = $packageHeads->count();
            $pdf->Cell(70, 3, '• ' . $packageCount . ' x ' . $package->name, 0, 1, 'L');

            // Filter hanya product ID tertentu
            $productDetails = DB::table('order_heads as oh')
              ->join('order_details as od', 'oh.id', '=', 'od.order_head_id')
              ->join('products as p', 'od.product', '=', 'p.id')
              ->where('oh.order_id', $order->id)
              ->where('oh.product_package', $packageId)
              ->whereIn('od.product', [8, 9, 10, 11, 12, 13])
              ->select('p.name as product_name', DB::raw('SUM(od.qty) as total_qty'))
              ->groupBy('p.name')
              ->get();

            foreach ($productDetails as $product) {
              $pdf->SetFont('helvetica', 'B', 8);
              $pdf->Cell(70, 3, '   - ' . $product->product_name . ' x ' . $product->total_qty, 0, 1, 'L');
            }


            $displayedPackages++;
          }
        }

        $totalPackageTypes = $packageGroups->count();
        $remainingPackageTypes = $totalPackageTypes - $displayedPackages;

        if ($remainingPackageTypes > 0) {
          $pdf->Cell(70, 3, '• +' . $remainingPackageTypes . ' paket lainnya', 0, 1, 'L');
        }
      } else {
        $pdf->Cell(70, 3, '• -', 0, 1, 'L');
      }

      $pdf->ln(0.5);
      $pdf->SetFont('helvetica', 'B', 6);
      $pdf->Cell(76, 1, '', $complex_cell_border, '', 'C');
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 8);
      $pdf->Cell(76, 5, 'PENGIRIMAN : ', $complex_cell_border);
      $pdf->SetFont('helvetica', '', 7);
      $pdf->SetX(22);
      $cityName = ($addressCustomer && $addressCustomer->city) ? $addressCustomer->city->name : '-';
      $pdf->Cell(76, 5, $deliveryMethod . ' - ' . $cityName . ' / -', 0);
      $pdf->ln();

      $pdf->SetFont('helvetica', 'B', 10);
      $pdf->Cell(76, 5, 'KEMASAN : ', $complex_cell_border, '', 'L');
      $pdf->SetX(22);
      $pdf->Cell(76, 5, $splitBoxText, 0);
      $pdf->ln();

      $fileName = 'order_delivery_label_' . $deliveryDetail->barcode . '.pdf';
      $exportPath = storage_path('app/public/export');
      $filePath = $exportPath . '/' . $fileName;

      if (!file_exists($exportPath)) {
        mkdir($exportPath, 0755, true);
      }

      $pdf->Output($filePath, 'F');

      return ResponseBuilder::asSuccess()
        ->withMessage('Label printed successfully')
        ->withData(['file_path' => asset('storage/export/' . $fileName)])
        ->build();

    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

  public function printLabels($productionCode, Request $request)
  {
    try {
      $printed = $request->query('printed');

      // Ambil deliveryDetails, filter printed jika ada
      $deliveryDetailsQuery = OrderDeliveryDetail::where('production_code', $productionCode)
        ->select('id', 'barcode', 'product_package', 'custom_request', 'branch_id', 'delivery_date', 'delivered_time', 'production_code', 'customer', 'address_id', 'address');

      if (!is_null($printed)) {
        $deliveryDetailsQuery->where('printed', (int) $printed);
      }

      $deliveryDetails = $deliveryDetailsQuery->get();

      if ($deliveryDetails->isEmpty()) {
        return ResponseBuilder::asError(404)
          ->withMessage('Order not found')
          ->build();
      }

      $customerIds = $deliveryDetails->pluck('customer')->unique()->toArray();
      $addressIds = $deliveryDetails->pluck('address_id')->unique()->toArray();
      $orderIds = $deliveryDetails->pluck('barcode')->toArray();

      $orders = Order::with('deliveryMethod')
        ->whereIn('id', $orderIds)
        ->get()
        ->keyBy('id');

      $orderno = $orders->pluck('orderno')->toArray();

      $orderHeads = OrderHead::with('productPackages')
        ->whereIn('orderno', $orderno)
        ->get();

      $labels = [];
      foreach ($orders as $order) {
        $key = $order->customer . '_' . $order->address_id;

        $filterOrderHeads = $orderHeads->filter(function ($head) use ($order) {
          return $head->orderno === $order->orderno;
        });

        if (!isset($labels[$key])) {
          $labels[$key] = collect();
        }

        $labels[$key] = $labels[$key]->merge($filterOrderHeads);
      }

      $customers = DB::table('customers')
        ->whereIn('id', $customerIds)
        ->select('id', 'name', 'phone')
        ->get()
        ->keyBy('id');

      $addresses = CustomerAddress::with('city:id,name')
        ->whereIn('id', $addressIds)
        ->get()
        ->keyBy('id');

      // Init PDF
      $pdf = new TCPDF();
      $pdf->setTitle('Order Delivery Label ' . $productionCode);
      $pdf->setMargins(1, 1, 1);
      $pdf->setFont('helvetica', '', 8);
      $pdf->setAutoPageBreak(false, 1);

      $barcodeStyle = [
        'position' => 'R',
        'align' => 'C',
        'stretch' => false,
        'fitwidth' => true,
        'border' => false,
        'fgcolor' => [0, 0, 0],
        'bgcolor' => false,
        'text' => true,
        'font' => 'helvetica',
        'fontsize' => 8,
        'stretchtext' => 4,
      ];

      $complexCellBorder = [
        'B' => ['width' => 0.2, 'color' => [0, 0, 0]],
      ];

      $no = 1;
      $splitBoxText = $order->split_box == 1 ? 'Pisah Box' : 'Gabung Box';
      foreach ($deliveryDetails as $detail) {
        $order = $orders->get($detail->barcode);
        if (!$order)
          continue;

        // Update printed
        $detail->update(['printed' => 1]);
        $order->update(['printed' => 1]);

        $pdf->AddPage('P', [100, 78]);

        $customer = $customers->get($detail->customer);
        $addressCustomer = $addresses->get($detail->address_id);
        $delivery = $order->deliveryMethod ? $order->deliveryMethod->name : '-';

        $groupKey = $detail->customer . '_' . $detail->address_id;
        $groupedOrderHeads = $labels[$groupKey] ?? collect();

        // Header
        $pdf->Image('../public/img/logo.png', '', 2, 10, 10, '', '', '', false, 300, 'C');
        $pdf->Cell(75, 3, $no++, 0, false, 'R');
        $pdf->setY(13);
        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->Cell(76, 1, '', $complexCellBorder, '', 'C');
        $pdf->Ln();

        // Production info
        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->Cell(76, 3, $detail->production_code . '/' . $detail->id . '/' . date('d-m-Y', strtotime($detail->delivery_date)), $complexCellBorder, '', 'C');
        $pdf->Ln();

        // Customer info
        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(76, 5, 'NAMA : ', $complexCellBorder, '', 'L');
        $pdf->SetX(15);
        $pdf->Cell(76, 5, $customer ? $customer->name : '-', 0);
        $pdf->Ln();

        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->Cell(76, 1, 'ALAMAT : ', '', 'L');
        $pdf->setFont('helvetica', '', 7);
        $pdf->SetY(24);
        $pdf->SetX(15);
        $pdf->MultiCell(65, 10, $detail->address, 0, 'L', false, 1);
        $pdf->Cell(76, 1, '', $complexCellBorder, '', 'L');
        $pdf->Ln();

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(76, 5, 'NO TELP : ', $complexCellBorder);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetX(16);
        $pdf->Cell(76, 5, $customer ? $customer->phone : '-', 0);
        $pdf->Ln();

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(76, 5, 'TANGGAL KIRIM : ', $complexCellBorder);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetX(26);
        $pdf->Cell(76, 5, $detail->delivery_date, 0);
        $pdf->Ln();

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(76, 5, 'WAKTU SAMPAI PUKUL : ', $complexCellBorder);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetX(36);
        $pdf->Cell(76, 5, $detail->delivered_time ?: '-', 0);
        $pdf->Ln();

        // Paket info
        $pdf->SetFont('helvetica', 'B', 7);
        $pdf->Cell(15, 3, 'PESANAN : ', 0, 0, 'L');
        $pdf->Ln(3);

        $pdf->SetFont('helvetica', 'B', 10);

        if ($groupedOrderHeads->isNotEmpty()) {
          $packageGroups = $groupedOrderHeads->groupBy('product_package');
          $displayedPackages = 0;

          foreach ($packageGroups as $packageId => $packageHeads) {
            if ($displayedPackages >= 8)
              break;

            $firstOrderHead = $packageHeads->first();
            $package = $firstOrderHead ? $firstOrderHead->productPackages : null;

            if ($package) {
              $packageCount = $packageHeads->count();
              $pdf->Cell(70, 3, '• ' . $packageCount . ' x ' . $package->name, 0, 1, 'L');

              // Filter produk ID tertentu
              $productDetails = DB::table('order_heads as oh')
                ->join('order_details as od', 'oh.id', '=', 'od.order_head_id')
                ->join('products as p', 'od.product', '=', 'p.id')
                ->where('oh.order_id', $order->id)
                ->where('oh.product_package', $packageId)
                ->whereIn('od.product', [8, 9, 10, 11, 12, 13])
                ->select('p.name as product_name', DB::raw('SUM(od.qty) as total_qty'))
                ->groupBy('p.name')
                ->get();

              foreach ($productDetails as $product) {
                $pdf->SetFont('helvetica', 'B', 8);
                $pdf->Cell(70, 3, '   - ' . $product->product_name . ' x ' . $product->total_qty, 0, 1, 'L');
              }

              $displayedPackages++;
            }
          }

          // Sisa paket yang tidak ditampilkan
          $totalPackageTypes = $packageGroups->count();
          $remainingPackageTypes = $totalPackageTypes - $displayedPackages;

          if ($remainingPackageTypes > 0) {
            $pdf->Cell(70, 3, '• +' . $remainingPackageTypes . ' paket lainnya', 0, 1, 'L');
          }
        } else {
          $pdf->Cell(70, 3, '• -', 0, 1, 'L');
        }

        $pdf->Ln(0.5);

        $pdf->SetFont('helvetica', 'B', 6);
        $pdf->Cell(76, 1, '', $complexCellBorder, '', 'C');
        $pdf->Ln();

        $pdf->SetFont('helvetica', 'B', 8);
        $pdf->Cell(76, 5, 'PENGIRIMAN : ', $complexCellBorder);
        $pdf->SetFont('helvetica', '', 7);
        $pdf->SetX(22);

        $cityName = ($addressCustomer && $addressCustomer->city) ? $addressCustomer->city->name : '-';
        $courierInfo = $delivery . ' - ' . $cityName . ' / -';
        $pdf->Cell(76, 5, $courierInfo, 0);
        $pdf->Ln();

        $pdf->SetFont('helvetica', 'B', 10);
        $pdf->Cell(76, 5, 'KEMASAN : ', $complexCellBorder, '', 'L');
        $pdf->SetX(22);
        $pdf->Cell(76, 5, $splitBoxText, 0);
        $pdf->ln();

        // $pdf->write1DBarcode((string) $detail->barcode, 'C128A', '', '', '', 14, 0.4, $barcodeStyle, 'N');
      }

      $fileName = 'order_delivery_label_' . $productionCode . '.pdf';
      $exportPath = storage_path('app/public/export');
      $filePath = $exportPath . '/' . $fileName;

      if (!file_exists($exportPath)) {
        mkdir($exportPath, 0755, true);
      }

      $pdf->Output($filePath, 'F');

      return ResponseBuilder::asSuccess()
        ->withMessage('Label printed successfully')
        ->withData([
          'request' => $printed,
          'file_path' => asset('storage/export/' . $fileName)
        ])
        ->build();
    } catch (\Throwable $th) {
      return ResponseBuilder::asError(500)
        ->withMessage($th->getMessage())
        ->build();
    }
  }

}
