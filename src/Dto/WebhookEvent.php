<?php

declare(strict_types=1);

namespace NXGate\Dto;

class WebhookEvent
{
    /**
     * @param string              $type Tipo do evento
     * @param array<string, mixed> $raw  Dados brutos do payload
     */
    public function __construct(
        public readonly string $type,
        public readonly array $raw = [],
    ) {}

    /**
     * Verifica se é um evento de cash-in.
     */
    public function isCashIn(): bool
    {
        return in_array($this->type, [
            'QR_CODE_COPY_AND_PASTE_PAID',
            'QR_CODE_COPY_AND_PASTE_REFUNDED',
        ], true);
    }

    /**
     * Verifica se é um evento de cash-out.
     */
    public function isCashOut(): bool
    {
        return in_array($this->type, [
            'PIX_CASHOUT_SUCCESS',
            'PIX_CASHOUT_ERROR',
            'PIX_CASHOUT_REFUNDED',
        ], true);
    }

    /**
     * Retorna o evento tipado como CashInWebhookEvent.
     */
    public function asCashIn(): ?CashInWebhookEvent
    {
        if (!$this->isCashIn()) {
            return null;
        }

        return CashInWebhookEvent::fromArray($this->raw);
    }

    /**
     * Retorna o evento tipado como CashOutWebhookEvent.
     */
    public function asCashOut(): ?CashOutWebhookEvent
    {
        if (!$this->isCashOut()) {
            return null;
        }

        return CashOutWebhookEvent::fromArray($this->raw);
    }
}
