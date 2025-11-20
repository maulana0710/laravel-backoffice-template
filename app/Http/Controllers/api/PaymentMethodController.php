<?php

namespace App\Http\Controllers\api;

use App\Http\Controllers\Controller;
use App\Enum\HttpResponse;
use App\Http\Repositories\BaseRepository;
use App\Models\PaymentMethod;
use Illuminate\Http\Request;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class PaymentMethodController extends Controller
{
    protected $baseRepository;

    public function __construct(PaymentMethod $paymentMethod)
    {
        $this->baseRepository = new BaseRepository($paymentMethod);
    }

    public function index(Request $request)
    {
        $paymentMethod = PaymentMethod::select('uuid', 'name', 'fl_active')
            ->latest()->get();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($paymentMethod)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Get Payment Method Successfully")
            ->build();
    }

    public function store(Request $request)
    {
        $requestData = $request->validate([
            'name' => 'required|string|max:255',
            'fl_active' => 'nullable|boolean',
        ]);

        $data = PaymentMethod::create($requestData);
        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Create Payment Method Successfully")
            ->build();
    }


    public function show($uuid)
    {
        $paymentMethod = PaymentMethod::where('uuid', $uuid)->first();
        if (!$paymentMethod) throw new NotFoundHttpException('Not Found');

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
            ->withData($paymentMethod)
            ->withHttpCode(HttpResponse::HTTP_CREATED)
            ->withMessage("Show Payment Method Successfully")
            ->build();
    }


    public function update(Request $request, $uuid)
    {
        $requestData = $request->validate([
            'name' => 'required|string|max:255',
            'fl_active' => 'nullable|boolean',
        ]);

        $paymentMethod = PaymentMethod::where('uuid', $uuid)->first();
        if (!$paymentMethod) throw new NotFoundHttpException('Not Found');

        $paymentMethod->update($requestData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($paymentMethod)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Update Payment Method Successfully")
            ->build();
    }


    public function destroy($uuid)
    {
        $paymentMethod = PaymentMethod::where('uuid', $uuid)->first();

        if (!$paymentMethod) throw new NotFoundHttpException('Not Found');
        $paymentMethod->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($paymentMethod)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Delete Payment Method Successfully")
            ->build();
    }
}
