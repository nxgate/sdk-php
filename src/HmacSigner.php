<?php

declare(strict_types=1);

namespace NXGate;

class HmacSigner
{
    public function __construct(
        private readonly string $clientId,
        private readonly string $hmacSecret,
    ) {}

    /**
     * Gera os headers HMAC para uma requisição.
     *
     * @param string $method   Método HTTP (GET, POST, etc.)
     * @param string $path     Caminho da requisição (ex: /pix/gerar)
     * @param string $body     Corpo da requisição (string JSON ou vazio)
     * @param string|null $timestamp Timestamp ISO 8601 (para testes)
     * @param string|null $nonce     Nonce único (para testes)
     *
     * @return array<string, string> Headers HMAC
     */
    public function sign(
        string $method,
        string $path,
        string $body = '',
        ?string $timestamp = null,
        ?string $nonce = null,
    ): array {
        $timestamp ??= gmdate('Y-m-d\TH:i:s\Z');
        $nonce ??= bin2hex(random_bytes(16));

        $payload = implode("\n", [
            strtoupper($method),
            $path,
            $timestamp,
            $nonce,
            $body,
        ]);

        $signature = base64_encode(
            hash_hmac('sha256', $payload, $this->hmacSecret, true)
        );

        return [
            'X-Client-ID' => $this->clientId,
            'X-HMAC-Signature' => $signature,
            'X-HMAC-Timestamp' => $timestamp,
            'X-HMAC-Nonce' => $nonce,
        ];
    }
}
