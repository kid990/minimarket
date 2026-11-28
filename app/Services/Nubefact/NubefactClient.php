<?php

namespace App\Services\Nubefact;

use Illuminate\Support\Facades\Http;

class NubefactClient
{
    /**
     * Send a document payload to Nubefact and return the decoded response.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws NubefactException
     */
    public function send(array $payload): array
    {
        $endpoint = $this->endpoint();
        $token = (string) config('nubefact.token');

        if ($endpoint === '' || $token === '') {
            throw new NubefactException('La integración con Nubefact no está configurada.');
        }

        $response = Http::withHeaders([
            'Authorization' => 'Token token="'.$token.'"',
            'Content-Type' => 'application/json',
            'Accept' => 'application/json',
        ])
            ->timeout((int) config('nubefact.timeout', 30))
            ->post($endpoint, $payload);

        if ($response->failed()) {
            throw NubefactException::fromResponse($response);
        }

        $body = $response->json();

        if (! is_array($body)) {
            throw new NubefactException('Nubefact devolvió una respuesta inválida.');
        }

        return $body;
    }

    /**
     * Resolve the full Nubefact endpoint from the configured route.
     */
    private function endpoint(): string
    {
        $ruta = trim((string) config('nubefact.ruta'));

        if ($ruta === '') {
            return '';
        }

        if (str_starts_with($ruta, 'http://') || str_starts_with($ruta, 'https://')) {
            return $ruta;
        }

        return rtrim((string) config('nubefact.base_url'), '/').'/'.ltrim($ruta, '/');
    }
}
