<?php

declare(strict_types=1);

namespace NXGate;

use NXGate\Dto\WebhookEvent;

class NXGateWebhook
{
    /**
     * Faz o parse de um payload de webhook.
     *
     * Aceita uma string JSON ou um array já decodificado.
     *
     * @param string|array<string, mixed> $payload Payload do webhook
     *
     * @return WebhookEvent Evento tipado
     *
     * @throws NXGateException Se o payload for inválido
     */
    public static function parse(string|array $payload): WebhookEvent
    {
        if (is_string($payload)) {
            $decoded = json_decode($payload, true);
            if (!is_array($decoded)) {
                throw new NXGateException(
                    title: 'Webhook Inválido',
                    description: 'O payload do webhook não é um JSON válido.',
                );
            }
            $payload = $decoded;
        }

        $type = $payload['type'] ?? null;
        if ($type === null || !is_string($type)) {
            throw new NXGateException(
                title: 'Webhook Inválido',
                description: 'O payload do webhook não contém o campo "type".',
            );
        }

        return new WebhookEvent(
            type: $type,
            raw: $payload,
        );
    }
}
