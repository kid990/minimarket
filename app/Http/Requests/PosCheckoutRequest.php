<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PosCheckoutRequest extends FormRequest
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
            'customer_document' => ['nullable', 'string', 'max:20'],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'customer_address' => ['nullable', 'string', 'max:500'],
            'amount_paid' => ['required', 'numeric', 'min:0'],
            'metodo_pago' => ['nullable', Rule::in(['efectivo', 'yape', 'plin', 'tarjeta'])],
            'document_type' => ['nullable', Rule::in(['none', 'boleta', 'factura'])],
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
            'amount_paid.required' => 'Ingresa el monto recibido.',
            'amount_paid.numeric' => 'El monto recibido debe ser un número.',
            'metodo_pago.required' => 'Selecciona el método de pago.',
            'metodo_pago.in' => 'El método de pago no es válido.',
            'document_type.in' => 'El comprobante debe ser boleta, factura o ninguno.',
            'items.required' => 'El carrito está vacío.',
            'items.min' => 'El carrito está vacío.',
            'items.*.product_id.exists' => 'El producto seleccionado no existe.',
            'items.*.quantity.min' => 'La cantidad debe ser al menos 1.',
        ];
    }
}
