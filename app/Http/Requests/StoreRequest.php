<?php

namespace App\Http\Requests;

use App\Models\Tienda;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return auth()->user()?->isSuperAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        /** @var Tienda|null $store */
        $store = $this->route('store');
        $creating = $store === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('tiendas', 'email')->ignore($store?->id),
            ],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string', 'max:255'],
            'max_cashiers' => ['required', 'integer', 'min:1', 'max:100'],
            'is_active' => ['boolean'],
            'admin_name' => [$creating ? 'required' : 'nullable', 'string', 'max:255'],
            'admin_email' => [
                $creating ? 'required' : 'nullable',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'admin_password' => [
                $creating ? 'required' : 'nullable',
                'string',
                'min:8',
                'confirmed',
            ],
        ];
    }

    /**
     * Check that the cashier limit is not lowered below the current staff.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            /** @var Tienda|null $store */
            $store = $this->route('store');

            if ($store === null || ! $this->filled('max_cashiers')) {
                return;
            }

            $cashiers = $store->cajeros()->count();

            if ((int) $this->input('max_cashiers') < $cashiers) {
                $validator->errors()->add(
                    'max_cashiers',
                    "La tienda ya tiene {$cashiers} cajeros; el límite no puede ser menor.",
                );
            }
        });
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'El nombre de la tienda es requerido.',
            'email.required' => 'El correo de la tienda es requerido.',
            'email.unique' => 'Ya existe una tienda con ese correo.',
            'max_cashiers.required' => 'Indica cuántos cajeros puede tener la tienda.',
            'max_cashiers.min' => 'La tienda debe permitir al menos un cajero.',
            'admin_name.required' => 'El nombre del administrador es requerido.',
            'admin_email.required' => 'El correo del administrador es requerido.',
            'admin_email.unique' => 'Ese correo ya está registrado.',
            'admin_password.required' => 'La contraseña del administrador es requerida.',
            'admin_password.min' => 'La contraseña debe tener al menos 8 caracteres.',
            'admin_password.confirmed' => 'La confirmación de la contraseña no coincide.',
        ];
    }
}
