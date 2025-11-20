<?php

namespace App\Http\Controllers\api;

use App\Enum\HttpResponse;
use App\Http\Controllers\Controller;
use App\Http\Repositories\BaseRepository;
use App\Models\Customer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use MarcinOrlowski\ResponseBuilder\ResponseBuilder;

class CustomerController extends Controller
{
    protected $baseRepository;

    public function __construct(Customer $user)
    {
        $this->baseRepository = new BaseRepository($user);
    }

    public function index(Request $request)
    {

        $data = Customer::select(
            'id',
            'uuid',
            'name',
            'phone',
            'email',
            'dob',
            'gender',
        )
            ->when($request->search, function ($query) use ($request) {
                $query->where(function ($q) use ($request) {
                    $q->where('name', 'like', '%' . $request->search . '%')
                        ->orWhere('phone', 'like', '%' . $request->search . '%')
                        ->orWhere('email', 'like', '%' . $request->search . '%')
                        ->orWhere('dob', 'like', '%' . $request->search . '%');
                });
            })
            ->paginate($request->per_page ?? 10);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($data)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Data Customer Berhasil Didapatkan")
            ->build();
    }

    public function store(Request $request)
    {
        try {
            $requestData = $request->validate([
                'name' => 'required|string|max:255',
                'phone' => 'required|string|max:255|unique:customers,phone',
                'email' => 'nullable|email|max:255|unique:customers,email',
                'dob' => 'nullable|date',
                'gender' => 'required|in:L,P',
            ]);

            $customer = Customer::updateOrCreate(
                ['phone' => $requestData['phone']],
                $requestData
            );

            $message = $customer->wasRecentlyCreated ? "Customer created successfully" : "Customer updated successfully";

            return ResponseBuilder::asSuccess(HttpResponse::HTTP_CREATED)
                ->withData($customer)
                ->withHttpCode(HttpResponse::HTTP_CREATED)
                ->withMessage($message)
                ->build();

        } catch (\Exception $e) {
            return ResponseBuilder::asError(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withMessage("An error occurred while creating the user.")
                ->withHttpCode(HttpResponse::HTTP_INTERNAL_SERVER_ERROR)
                ->withData(['error' => $e->getMessage()])
                ->build();
        }
    }


    public function show($uuid)
    {
        $customer = Customer::where('uuid', $uuid)->firstOrFail();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($customer)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Customer retrieved successfully")
            ->build();
    }

    public function update(Request $request, $uuid)
    {
        $customer = Customer::where('uuid', $uuid)->firstOrFail();

        $requestData = $request->validate([
            'name' => 'required|string|max:255',
            'phone' => 'required|string|max:255|unique:customers,phone,' . $customer->id,
            'email' => 'required|email|max:255|unique:customers,email,' . $customer->id,
            'dob' => 'required|date',
            'gender' => 'required|in:L,P',
        ]);

        $customer->update($requestData);

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withData($customer)
            ->withHttpCode(HttpResponse::HTTP_OK)
            ->withMessage("Customer updated successfully")
            ->build();
    }


    public function destroy($uuid)
    {
        $customer = Customer::where('uuid', $uuid)->firstOrFail();

        $customer->delete();

        return ResponseBuilder::asSuccess(HttpResponse::HTTP_OK)
            ->withMessage("Customer deleted successfully")
            ->build();
    }
}
