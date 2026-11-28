<?php

namespace App\Services\Documentos;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;

class DocumentoLookupService
{
    /**
     * Consult a DNI (8 digits) or RUC (11 digits).
     *
     * @return array{tipo: string, numero: string, nombre: string, direccion: ?string, estado: ?string, condicion: ?string}
     */
    public function consultar(string $numero): array
    {
        $numero = preg_replace('/\D+/', '', $numero) ?? '';

        return match (strlen($numero)) {
            8 => $this->consultarDni($numero),
            11 => $this->consultarRuc($numero),
            default => throw new DocumentoLookupException('El DNI debe tener 8 dígitos y el RUC 11 dígitos.'),
        };
    }

    /**
     * @return array{tipo: string, numero: string, nombre: string, direccion: null, estado: null, condicion: null}
     */
    public function consultarDni(string $dni): array
    {
        $data = $this->request("dni/{$dni}");

        $nombre = trim(implode(' ', array_filter([
            $data['nombres'] ?? null,
            $data['apellidoPaterno'] ?? null,
            $data['apellidoMaterno'] ?? null,
        ])));

        if ($nombre === '') {
            throw new DocumentoLookupException('No se encontraron datos para el DNI ingresado.');
        }

        return [
            'tipo' => 'dni',
            'numero' => $dni,
            'nombre' => $nombre,
            'direccion' => null,
            'estado' => null,
            'condicion' => null,
        ];
    }

    /**
     * @return array{tipo: string, numero: string, nombre: string, direccion: ?string, estado: ?string, condicion: ?string}
     */
    public function consultarRuc(string $ruc): array
    {
        $data = $this->request("ruc/{$ruc}");

        $razonSocial = trim((string) ($data['razonSocial'] ?? ''));

        if ($razonSocial === '') {
            throw new DocumentoLookupException('No se encontraron datos para el RUC ingresado.');
        }

        return [
            'tipo' => 'ruc',
            'numero' => $ruc,
            'nombre' => $razonSocial,
            'direccion' => isset($data['direccion']) ? trim((string) $data['direccion']) : null,
            'estado' => isset($data['estado']) ? strtoupper(trim((string) $data['estado'])) : null,
            'condicion' => isset($data['condicion']) ? strtoupper(trim((string) $data['condicion'])) : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function request(string $path): array
    {
        $url = rtrim((string) config('services.reniec.url'), '/');
        $token = (string) config('services.reniec.token');

        if ($url === '' || $token === '') {
            throw new DocumentoLookupException('La consulta DNI/RUC no está configurada.');
        }

        try {
            return Cache::remember(
                'documento:'.md5($path),
                now()->addHours(24),
                function () use ($url, $token, $path): array {
                    $response = Http::timeout((int) config('services.reniec.timeout', 10))
                        ->acceptJson()
                        ->get("{$url}/{$path}", ['token' => $token]);

                    if ($response->failed()) {
                        $body = $response->json();
                        $message = is_array($body) && is_string($body['message'] ?? null)
                            ? $body['message']
                            : 'No se pudo consultar el documento en este momento.';

                        throw new DocumentoLookupException($message);
                    }

                    $data = $response->json();

                    if (! is_array($data) || ($data['success'] ?? true) === false) {
                        $message = is_array($data) && is_string($data['message'] ?? null)
                            ? $data['message']
                            : 'No se encontraron datos para el documento ingresado.';

                        throw new DocumentoLookupException($message);
                    }

                    return $data;
                },
            );
        } catch (DocumentoLookupException $exception) {
            throw $exception;
        } catch (\Throwable) {
            throw new DocumentoLookupException('No se pudo consultar el documento en este momento.');
        }
    }
}
