<?php

declare(strict_types=1);

namespace NXGate\Tests;

use NXGate\Dto\CashInWebhookEvent;
use NXGate\Dto\CashOutWebhookEvent;
use NXGate\Dto\WebhookEvent;
use NXGate\NXGateException;
use NXGate\NXGateWebhook;
use PHPUnit\Framework\TestCase;

class NXGateWebhookTest extends TestCase
{
    public function testParseCashInPaidFromJsonString(): void
    {
        $payload = json_encode([
            'type' => 'QR_CODE_COPY_AND_PASTE_PAID',
            'data' => [
                'amount' => 150.50,
                'status' => 'PAID',
                'worked' => true,
                'tag' => 'order_123',
                'tx_id' => 'TX123456',
                'end_to_end' => 'E2E789',
                'payment_date' => '2026-03-11T10:00:00Z',
                'debtor_name' => 'João da Silva',
                'debtor_document' => '12345678901',
            ],
        ]);

        $event = NXGateWebhook::parse($payload);

        $this->assertInstanceOf(WebhookEvent::class, $event);
        $this->assertSame('QR_CODE_COPY_AND_PASTE_PAID', $event->type);
        $this->assertTrue($event->isCashIn());
        $this->assertFalse($event->isCashOut());
    }

    public function testParseCashInPaidAsTypedEvent(): void
    {
        $payload = [
            'type' => 'QR_CODE_COPY_AND_PASTE_PAID',
            'data' => [
                'amount' => 150.50,
                'status' => 'PAID',
                'worked' => true,
                'tag' => 'order_123',
                'tx_id' => 'TX123456',
                'end_to_end' => 'E2E789',
                'payment_date' => '2026-03-11T10:00:00Z',
                'debtor_name' => 'João da Silva',
                'debtor_document' => '12345678901',
            ],
        ];

        $event = NXGateWebhook::parse($payload);
        $cashIn = $event->asCashIn();

        $this->assertInstanceOf(CashInWebhookEvent::class, $cashIn);
        $this->assertSame(150.50, $cashIn->amount);
        $this->assertSame('PAID', $cashIn->status);
        $this->assertTrue($cashIn->worked);
        $this->assertSame('order_123', $cashIn->tag);
        $this->assertSame('TX123456', $cashIn->txId);
        $this->assertSame('E2E789', $cashIn->endToEnd);
        $this->assertSame('2026-03-11T10:00:00Z', $cashIn->paymentDate);
        $this->assertSame('João da Silva', $cashIn->debtorName);
        $this->assertSame('12345678901', $cashIn->debtorDocument);
        $this->assertTrue($cashIn->isPaid());
        $this->assertFalse($cashIn->isRefunded());
    }

    public function testParseCashInRefunded(): void
    {
        $payload = [
            'type' => 'QR_CODE_COPY_AND_PASTE_REFUNDED',
            'data' => [
                'amount' => 75.00,
                'status' => 'REFUNDED',
                'worked' => true,
            ],
        ];

        $event = NXGateWebhook::parse($payload);
        $cashIn = $event->asCashIn();

        $this->assertNotNull($cashIn);
        $this->assertTrue($cashIn->isRefunded());
        $this->assertFalse($cashIn->isPaid());
    }

    public function testParseCashOutSuccess(): void
    {
        $payload = [
            'type' => 'PIX_CASHOUT_SUCCESS',
            'worked' => true,
            'status' => 'COMPLETED',
            'idTransaction' => 'TXN_001',
            'amount' => 200.00,
            'key' => 'joao@email.com',
            'end_to_end' => 'E2E456',
            'payment_date' => '2026-03-11T11:00:00Z',
            'magic_id' => 'magic_001',
            'fee' => 1.50,
        ];

        $event = NXGateWebhook::parse($payload);

        $this->assertTrue($event->isCashOut());
        $this->assertFalse($event->isCashIn());

        $cashOut = $event->asCashOut();
        $this->assertInstanceOf(CashOutWebhookEvent::class, $cashOut);
        $this->assertSame(200.00, $cashOut->amount);
        $this->assertSame('COMPLETED', $cashOut->status);
        $this->assertTrue($cashOut->worked);
        $this->assertSame('TXN_001', $cashOut->idTransaction);
        $this->assertSame('joao@email.com', $cashOut->key);
        $this->assertSame('E2E456', $cashOut->endToEnd);
        $this->assertSame('magic_001', $cashOut->magicId);
        $this->assertSame(1.50, $cashOut->fee);
        $this->assertNull($cashOut->error);
        $this->assertTrue($cashOut->isSuccess());
        $this->assertFalse($cashOut->isError());
        $this->assertFalse($cashOut->isRefunded());
    }

    public function testParseCashOutError(): void
    {
        $payload = [
            'type' => 'PIX_CASHOUT_ERROR',
            'worked' => false,
            'status' => 'FAILED',
            'idTransaction' => 'TXN_002',
            'amount' => 50.00,
            'key' => '12345678901',
            'error' => 'Chave PIX não encontrada.',
        ];

        $event = NXGateWebhook::parse($payload);
        $cashOut = $event->asCashOut();

        $this->assertNotNull($cashOut);
        $this->assertTrue($cashOut->isError());
        $this->assertFalse($cashOut->isSuccess());
        $this->assertSame('Chave PIX não encontrada.', $cashOut->error);
    }

    public function testParseCashOutRefunded(): void
    {
        $payload = [
            'type' => 'PIX_CASHOUT_REFUNDED',
            'worked' => true,
            'status' => 'REFUNDED',
            'idTransaction' => 'TXN_003',
            'amount' => 100.00,
            'key' => '98765432100',
        ];

        $event = NXGateWebhook::parse($payload);
        $cashOut = $event->asCashOut();

        $this->assertNotNull($cashOut);
        $this->assertTrue($cashOut->isRefunded());
    }

    public function testCashInEventReturnsNullForCashOut(): void
    {
        $payload = [
            'type' => 'QR_CODE_COPY_AND_PASTE_PAID',
            'data' => ['amount' => 100, 'status' => 'PAID', 'worked' => true],
        ];

        $event = NXGateWebhook::parse($payload);

        $this->assertNull($event->asCashOut());
    }

    public function testCashOutEventReturnsNullForCashIn(): void
    {
        $payload = [
            'type' => 'PIX_CASHOUT_SUCCESS',
            'worked' => true,
            'status' => 'COMPLETED',
            'amount' => 100,
        ];

        $event = NXGateWebhook::parse($payload);

        $this->assertNull($event->asCashIn());
    }

    public function testParseThrowsOnInvalidJson(): void
    {
        $this->expectException(NXGateException::class);
        $this->expectExceptionMessage('Webhook Inválido');

        NXGateWebhook::parse('not valid json {{{');
    }

    public function testParseThrowsOnMissingType(): void
    {
        $this->expectException(NXGateException::class);
        $this->expectExceptionMessage('type');

        NXGateWebhook::parse(['data' => ['amount' => 100]]);
    }

    public function testParseAcceptsArrayPayload(): void
    {
        $payload = [
            'type' => 'PIX_CASHOUT_SUCCESS',
            'worked' => true,
            'status' => 'COMPLETED',
            'amount' => 300.00,
        ];

        $event = NXGateWebhook::parse($payload);

        $this->assertSame('PIX_CASHOUT_SUCCESS', $event->type);
    }

    public function testRawDataIsPreserved(): void
    {
        $payload = [
            'type' => 'QR_CODE_COPY_AND_PASTE_PAID',
            'data' => [
                'amount' => 100,
                'status' => 'PAID',
                'worked' => true,
                'custom_field' => 'custom_value',
            ],
        ];

        $event = NXGateWebhook::parse($payload);

        $this->assertSame($payload, $event->raw);
    }

    public function testUnknownTypeIsNotCashInOrCashOut(): void
    {
        $payload = [
            'type' => 'UNKNOWN_EVENT_TYPE',
            'data' => [],
        ];

        $event = NXGateWebhook::parse($payload);

        $this->assertFalse($event->isCashIn());
        $this->assertFalse($event->isCashOut());
        $this->assertNull($event->asCashIn());
        $this->assertNull($event->asCashOut());
    }
}
