<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderPackageRequest extends FormRequest {
  /**
   * Determine if the user is authorized to make this request.
   */
  public function authorize(): bool {
    return true;
  }

  /**
   * Get the validation rules that apply to the request.
   *
   * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
   */
  public function rules(): array {
    return [
      "delivery_date" => "required|date",
      "name" => "required|string|max:255",
      "province" => "required|exists:provinces,id",
      "city" => "required|exists:cities,id",
      "district" => "required|exists:districts,id",
      "village" => "required|exists:villages,id",
      "postcode" => "required|integer",
      "address" => "required|string|max:255",
      "packages" => "nullable|array",
      "packages.*.id" => "required|exists:order_heads,id",
      "packages.*.delivery_date" => "required|date",
      "packages.*.name" => "required|string|max:255",
      "packages.*.province" => "required|exists:provinces,id",
      "packages.*.city" => "required|exists:cities,id",
      "packages.*.district" => "required|exists:districts,id",
      "packages.*.village" => "required|exists:villages,id",
      "packages.*.postcode" => "required|integer",
      "packages.*.address" => "required|string|max:255"
    ];
  }
}
