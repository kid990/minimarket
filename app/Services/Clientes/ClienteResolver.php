<?php

namespace App\Services\Clientes;

use App\Models\Cliente;

class ClienteResolver
{
    /**
     * Find or create the customer for a sale.
     *
     * A blank document resolves to the store's generic "Consumidor final"
     * customer. Otherwise the customer is looked up by store + document and
     * created when it does not exist.
     */
    public function resolver(int $tiendaId, ?string $documento, ?string $nombre, ?string $direccion = null): Cliente
    {
        $documento = preg_replace('/\D+/', '', (string) $documento) ?? '';
        $nombre = trim((string) $nombre);
        $direccion = filled($direccion) ? trim((string) $direccion) : null;

        if ($documento === '') {
            return $this->consumidorFinal($tiendaId);
        }

        $cliente = Cliente::withoutGlobalScopes()
            ->where('tienda_id', $tiendaId)
            ->where('numero_documento', $documento)
            ->first();

        if (! $cliente) {
            return Cliente::create([
                'tienda_id' => $tiendaId,
                'numero_documento' => $documento,
                'nombre' => $nombre !== '' ? $nombre : $this->nombrePorDefecto($documento),
                'direccion' => $direccion,
                'es_generico' => false,
            ]);
        }

        $changes = [];

        if ($nombre !== '' && $cliente->nombre !== $nombre) {
            $changes['nombre'] = $nombre;
        }

        if ($direccion !== null && $cliente->direccion !== $direccion) {
            $changes['direccion'] = $direccion;
        }

        if ($changes !== []) {
            $cliente->update($changes);
        }

        return $cliente;
    }

    /**
     * Get or create the generic customer of the store.
     */
    public function consumidorFinal(int $tiendaId): Cliente
    {
        return Cliente::withoutGlobalScopes()->firstOrCreate(
            [
                'tienda_id' => $tiendaId,
                'es_generico' => true,
            ],
            [
                'nombre' => 'Consumidor final',
                'numero_documento' => null,
            ],
        );
    }

    private function nombrePorDefecto(string $documento): string
    {
        return strlen($documento) === 11
            ? "Cliente RUC {$documento}"
            : "Cliente DNI {$documento}";
    }
}
