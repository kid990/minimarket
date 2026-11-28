<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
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
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $tiendaId = auth()->user()->tienda_id;
        $compraId = $this->route('purchase')?->id;

        return [
            'supplier_id' => [
                'required',
                'integer',
                Rule::exists('proveedores', 'id')->where('tienda_id', $tiendaId),
            ],
            'purchase_order_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('compras', 'numero_orden')
                    ->where('tienda_id', $tiendaId)
                    ->ignore($compraId),
            ],
            'status' => ['required', 'in:draft,pending,received,cancelled'],
            'order_date' => ['required', 'date'],
            'expected_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'actual_delivery_date' => ['nullable', 'date', 'after_or_equal:order_date'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_number' => ['nullable', 'string', 'max:255'],
            'items' => ['nullable', 'array'],
            'items.*.product_id' => [
                'required_with:items',
                'integer',
                Rule::exists('productos', 'id')
                    ->where('tienda_id', $tiendaId)
                    ->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required_with:items', 'integer', 'min:1'],
            'items.*.unit_price' => ['required_with:items', 'numeric', 'min:0'],
            'items.*.received_quantity' => ['nullable', 'integer', 'min:0'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'supplier_id.required' => 'El proveedor es requerido.',
            'supplier_id.exists' => 'El proveedor seleccionado no existe.',
            'purchase_order_number.required' => 'El número de orden de compra es requerido.',
            'purchase_order_number.unique' => 'Este número de orden de compra ya existe.',
            'status.required' => 'El estado es requerido.',
            'status.in' => 'El estado debe ser: borrador, pendiente, recibido o cancelado.',
            'order_date.required' => 'La fecha de orden es requerida.',
            'order_date.date' => 'La fecha de orden debe ser una fecha válida.',
            'expected_delivery_date.date' => 'La fecha de entrega esperada debe ser una fecha válida.',
            'expected_delivery_date.after_or_equal' => 'La fecha de entrega esperada no puede ser anterior a la fecha de orden.',
            'actual_delivery_date.date' => 'La fecha de entrega real debe ser una fecha válida.',
            'actual_delivery_date.after_or_equal' => 'La fecha de entrega real no puede ser anterior a la fecha de orden.',
        ];
    }
}
