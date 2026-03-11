<?php

declare(strict_types=1);

namespace NXGate\Dto;

class TransactionResponse
{
    /**
     * @param string      $idTransaction Identificador da transação
     * @param string      $status        Status da transação
     * @param float       $amount        Valor da transação
     * @param string|null $paidAt        Data/hora do pagamento
     * @param string|null $endToEnd      Identificador end-to-end
     * @param array<string, mixed> $raw  Dados brutos da resposta
     */
    public function __construct(
        public readonly string $idTransaction,
        public readonly string $status,
        public readonly float $amount,
        public readonly ?string $paidAt = null,
        public readonly ?string $endToEnd = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            idTransaction: (string) ($data['idTransaction'] ?? ''),
            status: (string) ($data['status'] ?? ''),
            amount: (float) ($data['amount'] ?? 0.0),
            paidAt: isset($data['paidAt']) ? (string) $data['paidAt'] : null,
            endToEnd: isset($data['endToEnd']) ? (string) $data['endToEnd'] : null,
            raw: $data,
        );
    }
}
