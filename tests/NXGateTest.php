<?php

declare(strict_types=1);

namespace NXGate\Tests;

use NXGate\Dto\BalanceResponse;
use NXGate\Dto\PixGenerateRequest;
use NXGate\Dto\PixGenerateResponse;
use NXGate\Dto\PixWithdrawRequest;
use NXGate\Dto\PixWithdrawResponse;
use NXGate\Dto\SplitUser;
use NXGate\Dto\TransactionResponse;
use NXGate\NXGate;
use NXGate\PixKeyType;
use PHPUnit\Framework\TestCase;

class NXGateTest extends TestCase
{
    public function testPixGenerateRequestToArray(): void
    {
        $request = new PixGenerateRequest(
            valor: 100.50,
            nomePagador: 'João da Silva',
            documentoPagador: '12345678901',
            webhook: 'https://meusite.com/webhook',
            descricao: 'Pagamento teste',
        );

        $array = $request->toArray();

        $this->assertSame(100.50, $array['valor']);
        $this->assertSame('João da Silva', $array['nome_pagador']);
        $this->assertSame('12345678901', $array['documento_pagador']);
        $this->assertSame('https://meusite.com/webhook', $array['webhook']);
        $this->assertSame('Pagamento teste', $array['descricao']);
        $this->assertArrayNotHasKey('forcar_pagador', $array);
        $this->assertArrayNotHasKey('email_pagador', $array);
        $this->assertArrayNotHasKey('celular', $array);
        $this->assertArrayNotHasKey('magic_id', $array);
        $this->assertArrayNotHasKey('api_key', $array);
        $this->assertArrayNotHasKey('split_users', $array);
    }

    public function testPixGenerateRequestWithAllFields(): void
    {
        $request = new PixGenerateRequest(
            valor: 250.00,
            nomePagador: 'Maria Santos',
            documentoPagador: '98765432100',
            forcarPagador: true,
            emailPagador: 'maria@email.com',
            celular: '11999998888',
            descricao: 'Assinatura mensal',
            webhook: 'https://webhook.com/notify',
            magicId: 'order_456',
            apiKey: 'key_abc',
            splitUsers: [
                new SplitUser(username: 'user1', percentage: 70.0),
                new SplitUser(username: 'user2', percentage: 30.0),
            ],
        );

        $array = $request->toArray();

        $this->assertSame(250.00, $array['valor']);
        $this->assertTrue($array['forcar_pagador']);
        $this->assertSame('maria@email.com', $array['email_pagador']);
        $this->assertSame('11999998888', $array['celular']);
        $this->assertSame('order_456', $array['magic_id']);
        $this->assertSame('key_abc', $array['api_key']);
        $this->assertCount(2, $array['split_users']);
        $this->assertSame('user1', $array['split_users'][0]['username']);
        $this->assertSame(70.0, $array['split_users'][0]['percentage']);
        $this->assertSame('user2', $array['split_users'][1]['username']);
        $this->assertSame(30.0, $array['split_users'][1]['percentage']);
    }

    public function testPixWithdrawRequestToArray(): void
    {
        $request = new PixWithdrawRequest(
            valor: 50.00,
            chavePix: 'joao@email.com',
            tipoChave: PixKeyType::EMAIL,
            webhook: 'https://meusite.com/webhook',
        );

        $array = $request->toArray();

        $this->assertSame(50.00, $array['valor']);
        $this->assertSame('joao@email.com', $array['chave_pix']);
        $this->assertSame('EMAIL', $array['tipo_chave']);
        $this->assertSame('https://meusite.com/webhook', $array['webhook']);
        $this->assertArrayNotHasKey('documento', $array);
        $this->assertArrayNotHasKey('magic_id', $array);
        $this->assertArrayNotHasKey('api_key', $array);
    }

    public function testPixWithdrawRequestWithAllKeyTypes(): void
    {
        $keyTypes = [
            PixKeyType::CPF => 'CPF',
            PixKeyType::CNPJ => 'CNPJ',
            PixKeyType::PHONE => 'PHONE',
            PixKeyType::EMAIL => 'EMAIL',
            PixKeyType::RANDOM => 'RANDOM',
        ];

        foreach ($keyTypes as $enum => $expectedValue) {
            $request = new PixWithdrawRequest(
                valor: 10.0,
                chavePix: 'chave_teste',
                tipoChave: $enum,
            );

            $array = $request->toArray();
            $this->assertSame($expectedValue, $array['tipo_chave']);
        }
    }

    public function testPixGenerateResponseFromArray(): void
    {
        $data = [
            'status' => 'success',
            'message' => 'QR Code gerado com sucesso.',
            'paymentCode' => '00020126580014br.gov.bcb...',
            'idTransaction' => 'TX_ABC123',
            'paymentCodeBase64' => 'data:image/png;base64,iVBOR...',
        ];

        $response = PixGenerateResponse::fromArray($data);

        $this->assertSame('success', $response->status);
        $this->assertSame('QR Code gerado com sucesso.', $response->message);
        $this->assertSame('00020126580014br.gov.bcb...', $response->paymentCode);
        $this->assertSame('TX_ABC123', $response->idTransaction);
        $this->assertSame('data:image/png;base64,iVBOR...', $response->paymentCodeBase64);
    }

    public function testPixWithdrawResponseFromArray(): void
    {
        $data = [
            'status' => 'success',
            'message' => 'Saque realizado com sucesso.',
            'internalreference' => 'REF_XYZ789',
        ];

        $response = PixWithdrawResponse::fromArray($data);

        $this->assertSame('success', $response->status);
        $this->assertSame('Saque realizado com sucesso.', $response->message);
        $this->assertSame('REF_XYZ789', $response->internalReference);
    }

    public function testBalanceResponseFromArray(): void
    {
        $data = [
            'balance' => 1500.75,
            'blocked' => 200.00,
            'available' => 1300.75,
        ];

        $response = BalanceResponse::fromArray($data);

        $this->assertSame(1500.75, $response->balance);
        $this->assertSame(200.00, $response->blocked);
        $this->assertSame(1300.75, $response->available);
    }

    public function testTransactionResponseFromArray(): void
    {
        $data = [
            'idTransaction' => 'TXN_001',
            'status' => 'COMPLETED',
            'amount' => 300.00,
            'paidAt' => '2026-03-11T10:00:00Z',
            'endToEnd' => 'E2E123456',
            'extra_field' => 'extra_value',
        ];

        $response = TransactionResponse::fromArray($data);

        $this->assertSame('TXN_001', $response->idTransaction);
        $this->assertSame('COMPLETED', $response->status);
        $this->assertSame(300.00, $response->amount);
        $this->assertSame('2026-03-11T10:00:00Z', $response->paidAt);
        $this->assertSame('E2E123456', $response->endToEnd);
        $this->assertSame('extra_value', $response->raw['extra_field']);
    }

    public function testTransactionResponseWithNullOptionalFields(): void
    {
        $data = [
            'idTransaction' => 'TXN_002',
            'status' => 'PENDING',
            'amount' => 50.00,
        ];

        $response = TransactionResponse::fromArray($data);

        $this->assertNull($response->paidAt);
        $this->assertNull($response->endToEnd);
    }

    public function testSplitUserToArray(): void
    {
        $user = new SplitUser(username: 'partner1', percentage: 15.5);

        $array = $user->toArray();

        $this->assertSame('partner1', $array['username']);
        $this->assertSame(15.5, $array['percentage']);
    }

    public function testNXGateCanBeInstantiated(): void
    {
        $client = new NXGate(
            clientId: 'test_id',
            clientSecret: 'test_secret',
        );

        $this->assertInstanceOf(NXGate::class, $client);
    }

    public function testNXGateCanBeInstantiatedWithHmac(): void
    {
        $client = new NXGate(
            clientId: 'test_id',
            clientSecret: 'test_secret',
            hmacSecret: 'hmac_secret',
        );

        $this->assertInstanceOf(NXGate::class, $client);
    }

    public function testNXGateCanBeInstantiatedWithCustomBaseUrl(): void
    {
        $client = new NXGate(
            clientId: 'test_id',
            clientSecret: 'test_secret',
            baseUrl: 'https://sandbox.nxgate.com.br',
        );

        $this->assertInstanceOf(NXGate::class, $client);
    }

    public function testPixKeyTypeEnum(): void
    {
        $this->assertSame('CPF', PixKeyType::CPF->value);
        $this->assertSame('CNPJ', PixKeyType::CNPJ->value);
        $this->assertSame('PHONE', PixKeyType::PHONE->value);
        $this->assertSame('EMAIL', PixKeyType::EMAIL->value);
        $this->assertSame('RANDOM', PixKeyType::RANDOM->value);
    }

    public function testPixKeyTypeFromValue(): void
    {
        $this->assertSame(PixKeyType::CPF, PixKeyType::from('CPF'));
        $this->assertSame(PixKeyType::EMAIL, PixKeyType::from('EMAIL'));
    }

    public function testBalanceResponseDefaultValues(): void
    {
        $response = BalanceResponse::fromArray([]);

        $this->assertSame(0.0, $response->balance);
        $this->assertSame(0.0, $response->blocked);
        $this->assertSame(0.0, $response->available);
    }

    public function testPixGenerateResponseDefaultValues(): void
    {
        $response = PixGenerateResponse::fromArray([]);

        $this->assertSame('', $response->status);
        $this->assertSame('', $response->message);
        $this->assertSame('', $response->paymentCode);
        $this->assertSame('', $response->idTransaction);
        $this->assertSame('', $response->paymentCodeBase64);
    }
}
