<?php

namespace App\Services\Nubefact;

use Illuminate\Http\Client\Response;
use RuntimeException;

class NubefactException extends RuntimeException
{
    /**
     * @param  array<string, mixed>|null  $body
     */
    public function __construct(
        string $message,
        private readonly ?array $body = null,
        private readonly ?int $status = null,
    ) {
        parent::__construct($message);
    }

    /**
     * Build an exception from a failed Nubefact HTTP response.
     */
    public static function fromResponse(Response $response): self
    {
        $body = $response->json();
        $message = null;

        if (is_array($body)) {
            $message = $body['errors'] ?? $body['error'] ?? $body['mensaje'] ?? null;

            if (is_array($message)) {
                $message = implode(' ', array_map(static fn ($item) => (string) $item, $message));
            }
        }

        if (! is_string($message) || trim($message) === '') {
            $message = 'Nubefact rechazó la solicitud.';
        }

        return new self(
            trim($message).' (HTTP '.$response->status().')',
            is_array($body) ? $body : null,
            $response->status(),
        );
    }

    /**
     * @return array<string, mixed>|null
     */
    public function body(): ?array
    {
        return $this->body;
    }

    public function status(): ?int
    {
        return $this->status;
    }
}
