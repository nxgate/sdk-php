<?php

declare(strict_types=1);

namespace NXGate\Dto;

class CashOutWebhookEvent
{
    /**
     * @param string      $type           Tipo do evento
     * @param float       $amount         Valor do saque
     * @param string      $status         Status do saque
     * @param bool        $worked         Se foi processado com sucesso
     * @param string|null $idTransaction  ID da transação
     * @param string|null $key            Chave PIX utilizada
     * @param string|null $endToEnd       Identificador end-to-end
     * @param string|null $paymentDate    Data do pagamento
     * @param string|null $magicId        Identificador externo
     * @param float|null  $fee            Taxa cobrada
     * @param string|null $error          Mensagem de erro (se houver)
     * @param array<string, mixed> $raw   Dados brutos
     */
    public function __construct(
        public readonly string $type,
        public readonly float $amount,
        public readonly string $status,
        public readonly bool $worked,
        public readonly ?string $idTransaction = null,
        public readonly ?string $key = null,
        public readonly ?string $endToEnd = null,
        public readonly ?string $paymentDate = null,
        public readonly ?string $magicId = null,
        public readonly ?float $fee = null,
        public readonly ?string $error = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        return new self(
            type: (string) ($payload['type'] ?? ''),
            amount: (float) ($payload['amount'] ?? 0.0),
            status: (string) ($payload['status'] ?? ''),
            worked: (bool) ($payload['worked'] ?? false),
            idTransaction: isset($payload['idTransaction']) ? (string) $payload['idTransaction'] : null,
            key: isset($payload['key']) ? (string) $payload['key'] : null,
            endToEnd: isset($payload['end_to_end']) ? (string) $payload['end_to_end'] : null,
            paymentDate: isset($payload['payment_date']) ? (string) $payload['payment_date'] : null,
            magicId: isset($payload['magic_id']) ? (string) $payload['magic_id'] : null,
            fee: isset($payload['fee']) ? (float) $payload['fee'] : null,
            error: isset($payload['error']) ? (string) $payload['error'] : null,
            raw: $payload,
        );
    }

    /**
     * Verifica se o saque foi bem sucedido.
     */
    public function isSuccess(): bool
    {
        return $this->type === 'PIX_CASHOUT_SUCCESS';
    }

    /**
     * Verifica se houve erro no saque.
     */
    public function isError(): bool
    {
        return $this->type === 'PIX_CASHOUT_ERROR';
    }

    /**
     * Verifica se houve estorno do saque.
     */
    public function isRefunded(): bool
    {
        return $this->type === 'PIX_CASHOUT_REFUNDED';
    }
}
