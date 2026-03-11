<?php

declare(strict_types=1);

namespace NXGate;

use Exception;
use Throwable;

class NXGateException extends Exception
{
    public function __construct(
        public readonly string $title,
        public readonly string $description,
        public readonly int $httpStatus = 0,
        int $code = 0,
        ?Throwable $previous = null,
    ) {
        $message = "[{$this->title}] {$this->description}";
        if ($this->httpStatus > 0) {
            $message = "HTTP {$this->httpStatus} - {$message}";
        }

        parent::__construct($message, $code, $previous);
    }

    /**
     * Cria uma exceção a partir da resposta da API.
     *
     * @param int    $httpStatus Código HTTP da resposta
     * @param string $body       Corpo da resposta
     */
    public static function fromResponse(int $httpStatus, string $body): self
    {
        $data = json_decode($body, true);

        $title = $data['error'] ?? $data['title'] ?? $data['status'] ?? 'Erro';
        $description = $data['error_description']
            ?? $data['description']
            ?? $data['message']
            ?? $body;
        $code = (int) ($data['code'] ?? 0);

        return new self(
            title: (string) $title,
            description: (string) $description,
            httpStatus: $httpStatus,
            code: $code,
        );
    }

    /**
     * Cria uma exceção para erro de rede/cURL.
     */
    public static function networkError(string $curlError, int $curlErrno): self
    {
        return new self(
            title: 'Erro de Rede',
            description: $curlError,
            httpStatus: 0,
            code: $curlErrno,
        );
    }

    /**
     * Cria uma exceção para timeout de retentativas.
     */
    public static function maxRetriesExceeded(int $httpStatus, string $body): self
    {
        return new self(
            title: 'Limite de Retentativas',
            description: "Todas as tentativas falharam. Última resposta: {$body}",
            httpStatus: $httpStatus,
            code: 0,
        );
    }
}
