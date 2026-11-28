<?php

namespace App\Http\Controllers;

use App\Models\Cliente;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    use AuthorizesRequests;

    /**
     * Display the customers created automatically by sales.
     */
    public function index(): Response
    {
        $this->authorize('viewAny', Cliente::class);

        return Inertia::render('Customers/Index', [
            'customers' => Cliente::query()
                ->where('tienda_id', auth()->user()->tienda_id)
                ->where('es_generico', false)
                ->latest()
                ->paginate(15)
                ->through(fn (Cliente $cliente) => [
                    'id' => $cliente->id,
                    'full_name' => $cliente->nombre,
                    'email' => $cliente->email,
                    'address' => $cliente->direccion,
                    'identification_number' => $cliente->numero_documento,
                ]),
        ]);
    }
}
