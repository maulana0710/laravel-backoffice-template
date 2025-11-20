<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Http\Repositories\BaseRepository;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductPackage;
use App\Models\Voucher;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class VoucherController extends Controller
{
    protected $baseRepository;

    public function __construct(Voucher $user)
    {
        $this->baseRepository = new BaseRepository($user);
    }

    public function index(Request $request)
    {
        $data = Voucher::select(
            'id',
            'uuid',
            'kode',
            'package',
            'customer',
            'disc',
            'bill',
            'disc_tipe',
            'bill_tipe',
            'input_id',
            'usable',
            'fl_used',
            'used_at',
            'started_at',
            'expired_at',
        )->with('user_input:id,name,uuid')
            ->with('package:id,name,uuid')
            ->with('customer:id,name,uuid')
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('kode', 'like', '%' . $request->search . '%');
                });
            })
            ->when($request->input_uuid, function ($query) use ($request) {
                $query->whereRelation('user_input', 'uuid', $request->input_uuid);
            })
            ->when($request->package_uuid, function ($query) use ($request) {
                $query->whereRelation('package', 'uuid', $request->package_uuid);
            })
            ->when($request->customer_uuid, function ($query) use ($request) {
                $query->whereRelation('customer', 'uuid', $request->customer_uuid);
            })
            ->latest()
            ->paginate($request->per_page ?? 10);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Data Voucher Berhasil Didapatkan")
            ->build();
    }

    public function store(Request $request)
    {
        try {
            $requestData = $request->validate([
                'package_uuid' => 'nullable',
                'customer_uuid' => 'nullable',
                'disc_tipe' => 'required|in:percentage,nominal',
                'bill_tipe' => 'nullable|in:percentage,nominal',
                'usable' => 'required|in:once,repeatly',
                'qty' => 'required|integer|min:1',
                'started_at' => 'required|date',
                'expired_at' => 'required|date',
            ]);

            $extraRules = [];
            if ($requestData['disc_tipe'] == 'nominal') {
                $extraRules['disc'] = 'required|integer|min:1';
            } else {
                $extraRules['disc'] = 'required|integer|max:100';
            }

            if ($requestData['bill_tipe'] == 'nominal') {
                $extraRules['bill'] = 'nullable|integer';
            } else {
                $extraRules['bill'] = 'nullable|integer|max:100';
            }

            $request->validate($extraRules);

            $package = ProductPackage::where('uuid', $requestData['package_uuid'])->first();
            $customer = Customer::where('uuid', $requestData['customer_uuid'])->first();

            $createdVouchers = [];
            for ($x = 1; $x <= $requestData['qty']; $x++) {
                $voucherData = [
                    'kode' => $this->generateVoucherNumber(),
                    'package' => $package->id ?? null,
                    'customer' => $customer->id ?? null,
                    'started_at' => $requestData['started_at'],
                    'expired_at' => $requestData['expired_at'],
                    'disc_tipe' => $requestData['disc_tipe'],
                    'disc' => $request->disc,
                    'bill_tipe' => $requestData['bill_tipe'],
                    'bill' => $request->bill,
                    'usable' => $requestData['usable'],
                    'input_id' => Auth::user()->id
                ];
                $createdVouchers[] = Voucher::create($voucherData)->load('package', 'customer', 'user_input');
            }

            return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
                ->withData($createdVouchers)
                ->withHttpCode(HttpResponse::HTTP_CREATED)
                ->withMessage("Voucher created successfully")
                ->build();
        } catch (\Exception $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withMessage("An error occurred while creating the voucher.")
                ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withData(['error' => $e->getMessage()])
                ->build();
        }
    }

    private function generateVoucherNumber()
    {
        $number = 'FWB' . strtoupper(substr(md5(mt_rand()), 0, 12));
        if (Voucher::where('kode', '=', '' . $number . '')->count() > 0) {
            return $this->generateVoucherNumber();
        } else {
            return $number;
        }
    }

    public function show($uuid)
    {
        $voucher = Voucher::where('uuid', $uuid)->with('user_input', 'customer', 'package')->firstOrFail();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($voucher)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Voucher retrieved successfully")
            ->build();
    }

    public function update(Request $request, $uuid)
    {
        $voucher = Voucher::where('uuid', $uuid)->firstOrFail();

        if ($voucher->usable === 'once' && $voucher->fl_used === 1) {
            return ResponseBuilder::asError(HttpResponse::HTTP_FORBIDDEN)
                ->withMessage("This voucher cannot be edited as it has already been used.")
                ->withHttpCode(HttpResponse::HTTP_FORBIDDEN)
                ->build();
        }

        $requestData = $request->validate([
            'package_uuid' => 'nullable',
            'customer_uuid' => 'nullable',
            'disc' => 'required|integer|min:0',
            'bill' => 'nullable|integer|min:0',
            'disc_tipe' => 'required|in:percentage,nominal',
            'bill_tipe' => 'nullable|in:percentage,nominal',
            'usable' => 'required|in:once,repeatly',
            'started_at' => 'required|date',
            'expired_at' => 'required|date',
        ]);

        $extraRules = [];
        if ($requestData['disc_tipe'] == 'nominal') {
            $extraRules['disc'] = 'required|integer|min:1';
        } else {
            $extraRules['disc'] = 'required|integer|max:100';
        }

        if ($requestData['bill_tipe'] == 'nominal') {
            $extraRules['bill'] = 'nullable|integer';
        } else {
            $extraRules['bill'] = 'nullable|integer|max:100';
        }

        $request->validate($extraRules);

        if ($request->package_uuid) {
            $package = ProductPackage::where('uuid', $requestData['package_uuid'])->first();
            $requestData['package'] = $package->id;
        }

        if ($request->customer_uuid) {
            $customer = Customer::where('uuid', $requestData['customer_uuid'])->first();
            $requestData['customer'] = $customer->id;
        }

        $voucher->update($requestData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($voucher)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Voucher updated successfully")
            ->build();
    }


    public function destroy($uuid)
    {
        $voucher = Voucher::where('uuid', $uuid)->firstOrFail();
        $voucher->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withMessage("Voucher deleted successfully")
            ->build();
    }
}
