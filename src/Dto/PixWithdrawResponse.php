<?php

declare(strict_types=1);

namespace NXGate\Dto;

class PixWithdrawResponse
{
    public function __construct(
        public readonly string $status,
        public readonly string $message,
        public readonly string $internalReference,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            status: (string) ($data['status'] ?? ''),
            message: (string) ($data['message'] ?? ''),
            internalReference: (string) ($data['internalreference'] ?? ''),
        );
    }
}
