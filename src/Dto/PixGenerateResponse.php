<?php

declare(strict_types=1);

namespace NXGate\Dto;

class PixGenerateResponse
{
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly string $paymentCode,
        public readonly string $idTransaction,
        public readonly string $paymentCodeBase64,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: (string) ($data['status'] ?? ''),
            message: (string) ($data['message'] ?? ''),
            paymentCode: (string) ($data['paymentCode'] ?? ''),
            idTransaction: (string) ($data['idTransaction'] ?? ''),
            paymentCodeBase64: (string) ($data['paymentCodeBase64'] ?? ''),
        );
    }
}
