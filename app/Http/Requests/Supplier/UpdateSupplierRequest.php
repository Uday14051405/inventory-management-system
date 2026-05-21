<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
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
        $supplier = $this->route('supplier');
        $supplierId = $supplier instanceof \App\Models\Supplier ? $supplier->id : $supplier;

        return [
            'supplier_name' => 'sometimes|required|string|max:255',
            'email' => 'sometimes|required|email|max:255|unique:suppliers,email,' . $supplierId,
            'phone' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'gst_number' => [
                'nullable',
                'string',
                'regex:/^\d{2}[A-Z]{5}\d{4}[A-Z]{1}[A-Z\d]{1}[Z]{1}[A-Z\d]{1}$/',
                'unique:suppliers,gst_number,' . $supplierId,
            ],
        ];
    }
}
