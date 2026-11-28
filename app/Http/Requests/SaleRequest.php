<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaleRequest extends FormRequest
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
        $ventaId = $this->route('sale')?->id;

        return [
            'customer_document' => ['nullable', 'string', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'invoice_number' => [
                'required',
                'string',
                'max:255',
                Rule::unique('ventas', 'numero_comprobante')
                    ->where('tienda_id', $tiendaId)
                    ->ignore($ventaId),
            ],
            'status' => ['required', 'in:draft,pending,paid,cancelled'],
            'metodo_pago' => ['nullable', Rule::in(['efectivo', 'yape', 'plin', 'tarjeta'])],
            'document_type' => ['nullable', Rule::in(['factura', 'boleta'])],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'payment_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'amount_paid' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'reference_number' => ['nullable', 'string', 'max:255'],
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
     * Validate document requirements once the basic rules pass.
     */
    public function after(): array
    {
        return [
            function (Validator $validator) {
                $documento = preg_replace('/\D+/', '', (string) $this->input('customer_document')) ?? '';
                $tipo = (string) $this->input('document_type');

                if ($documento !== '' && ! in_array(strlen($documento), [8, 11], true)) {
                    $validator->errors()->add(
                        'customer_document',
                        'El DNI debe tener 8 dígitos y el RUC 11 dígitos.',
                    );
                }

                if ($tipo === 'factura') {
                    if (strlen($documento) !== 11) {
                        $validator->errors()->add(
                            'customer_document',
                            'Para emitir una factura se requiere RUC de 11 dígitos.',
                        );
                    }

                    if (trim((string) $this->input('customer_name')) === '') {
                        $validator->errors()->add(
                            'customer_name',
                            'La razón social es obligatoria para la factura.',
                        );
                    }
                }
            },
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
            'invoice_number.required' => 'El número de comprobante es requerido.',
            'invoice_number.unique' => 'Este número de comprobante ya existe.',
            'status.required' => 'El estado es requerido.',
            'status.in' => 'El estado debe ser: borrador, pendiente, pagado o cancelado.',
            'metodo_pago.in' => 'El método de pago no es válido.',
            'document_type.in' => 'El comprobante debe ser factura o boleta.',
            'invoice_date.required' => 'La fecha de emisión es requerida.',
            'invoice_date.date' => 'La fecha de emisión debe ser una fecha válida.',
            'due_date.date' => 'La fecha de vencimiento debe ser una fecha válida.',
            'due_date.after_or_equal' => 'La fecha de vencimiento no puede ser anterior a la fecha de emisión.',
            'payment_date.date' => 'La fecha de pago debe ser una fecha válida.',
            'payment_date.after_or_equal' => 'La fecha de pago no puede ser anterior a la fecha de emisión.',
            'amount_paid.numeric' => 'El monto pagado debe ser un número.',
            'items.required' => 'Debes agregar al menos un producto a la venta.',
            'items.min' => 'Debes agregar al menos un producto a la venta.',
            'items.*.product_id.required' => 'Cada ítem debe tener un producto.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.quantity.required' => 'La cantidad es requerida.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
        ];
    }
}
