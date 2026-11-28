<?php

namespace App\Http\Controllers;

use App\Services\Documentos\DocumentoLookupException;
use App\Services\Documentos\DocumentoLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class DocumentoController extends Controller
{
    /**
     * Consult a DNI or RUC using the configured provider.
     */
    public function consultar(Request $request, DocumentoLookupService $service): JsonResponse
    {
        $data = $request->validate([
            'numero' => ['required', 'string', 'max:20'],
        ]);

        $numero = preg_replace('/\D+/', '', $data['numero']) ?? '';

        if (! in_array(strlen($numero), [8, 11], true)) {
            throw ValidationException::withMessages([
                'numero' => 'El DNI debe tener 8 dígitos y el RUC 11 dígitos.',
            ]);
        }

        try {
            $resultado = $service->consultar($numero);
        } catch (DocumentoLookupException $exception) {
            return response()->json([
                'message' => $exception->getMessage(),
            ], 422);
        }

        return response()->json($resultado);
    }
}
