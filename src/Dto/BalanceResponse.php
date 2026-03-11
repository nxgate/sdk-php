<?php

declare(strict_types=1);

namespace NXGate\Dto;

class BalanceResponse
{
    public function __construct(
        public readonly float $balance,
        public readonly float $blocked,
        public readonly float $available,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            balance: (float) ($data['balance'] ?? 0.0),
            blocked: (float) ($data['blocked'] ?? 0.0),
            available: (float) ($data['available'] ?? 0.0),
        );
    }
}
