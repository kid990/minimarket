<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaleReturnRequest extends FormRequest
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

        return [
            'sale_id' => [
                'required',
                'integer',
                Rule::exists('ventas', 'id')
                    ->where('tienda_id', $tiendaId)
                    ->where('estado', 'paid')
                    ->whereNull('deleted_at'),
            ],
            'return_date' => ['required', 'date', 'before_or_equal:today'],
            'reason' => ['required', 'string', 'max:255'],
            'metodo_reembolso' => ['nullable', Rule::in(['efectivo', 'yape', 'plin', 'tarjeta'])],
            'reingresa_stock' => ['boolean'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => [
                'required',
                'integer',
                Rule::exists('productos', 'id')
                    ->where('tienda_id', $tiendaId)
                    ->whereNull('deleted_at'),
            ],
            'items.*.quantity' => ['required', 'integer', 'min:1'],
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
            'sale_id.required' => 'La venta es requerida.',
            'sale_id.exists' => 'La venta seleccionada no existe o no está pagada.',
            'return_date.required' => 'La fecha de devolución es requerida.',
            'return_date.date' => 'La fecha de devolución debe ser una fecha válida.',
            'return_date.before_or_equal' => 'La fecha de devolución no puede ser futura.',
            'reason.required' => 'Selecciona un motivo para la devolución.',
            'metodo_reembolso.in' => 'El método de reembolso no es válido.',
            'items.required' => 'Debes seleccionar al menos un producto a devolver.',
            'items.min' => 'Debes seleccionar al menos un producto a devolver.',
            'items.*.product_id.required' => 'Cada ítem debe tener un producto.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.quantity.required' => 'La cantidad es requerida.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
        ];
    }
}
