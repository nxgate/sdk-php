<?php

declare(strict_types=1);

namespace NXGate\Dto;

class SplitUser
{
    public function __construct(
        public readonly string $username,
        public readonly float $percentage,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'username' => $this->username,
            'percentage' => $this->percentage,
        ];
    }
}
