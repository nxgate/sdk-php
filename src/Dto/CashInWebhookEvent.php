<?php

declare(strict_types=1);

namespace NXGate\Dto;

class CashInWebhookEvent
{
    /**
     * @param string      $type            Tipo do evento
     * @param float       $amount          Valor recebido
     * @param string      $status          Status do pagamento
     * @param bool        $worked          Se foi processado com sucesso
     * @param string|null $tag             Tag/identificador
     * @param string|null $txId            ID da transação
     * @param string|null $endToEnd        Identificador end-to-end
     * @param string|null $paymentDate     Data do pagamento
     * @param string|null $debtorName      Nome do pagador
     * @param string|null $debtorDocument  Documento do pagador
     * @param array<string, mixed> $raw    Dados brutos
     */
    public function __construct(
        public readonly string $type,
        public readonly float $amount,
        public readonly string $status,
        public readonly bool $worked,
        public readonly ?string $tag = null,
        public readonly ?string $txId = null,
        public readonly ?string $endToEnd = null,
        public readonly ?string $paymentDate = null,
        public readonly ?string $debtorName = null,
        public readonly ?string $debtorDocument = null,
        public readonly array $raw = [],
    ) {}

    /**
     * @param array<string, mixed> $payload
     */
    public static function fromArray(array $payload): self
    {
        $data = $payload['data'] ?? $payload;

        return new self(
            type: (string) ($payload['type'] ?? ''),
            amount: (float) ($data['amount'] ?? 0.0),
            status: (string) ($data['status'] ?? ''),
            worked: (bool) ($data['worked'] ?? false),
            tag: isset($data['tag']) ? (string) $data['tag'] : null,
            txId: isset($data['tx_id']) ? (string) $data['tx_id'] : null,
            endToEnd: isset($data['end_to_end']) ? (string) $data['end_to_end'] : null,
            paymentDate: isset($data['payment_date']) ? (string) $data['payment_date'] : null,
            debtorName: isset($data['debtor_name']) ? (string) $data['debtor_name'] : null,
            debtorDocument: isset($data['debtor_document']) ? (string) $data['debtor_document'] : null,
            raw: $payload,
        );
    }

    /**
     * Verifica se o pagamento foi efetuado.
     */
    public function isPaid(): bool
    {
        return $this->type === 'QR_CODE_COPY_AND_PASTE_PAID';
    }

    /**
     * Verifica se houve estorno.
     */
    public function isRefunded(): bool
    {
        return $this->type === 'QR_CODE_COPY_AND_PASTE_REFUNDED';
    }
}
