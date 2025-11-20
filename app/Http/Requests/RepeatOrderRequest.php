<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class RepeatOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'payment_method' => 'required|exists:payment_methods,uuid',
            'customer' => 'required|exists:customers,uuid',
            'delivery.method' => 'required|exists:delivery_methods,uuid',
            'delivery.price' => 'required|numeric|min:0',
            'delivery.date' => 'required|date',
            'delivery.address' => 'required|exists:customer_addresses,uuid',
            'order_type' => 'required|in:pre_order,ready_stock',
            'order_package' => 'required|array',
            'order_package.*.product_package' => 'required|exists:product_packages,uuid',
            'order_package.*.products' => 'required|array',
            'order_package.*.products.*.uuid' => 'required|exists:products,uuid',
            'order_package.*.products.*.qty' => 'required|integer|min:1',
        ];
    }
}
