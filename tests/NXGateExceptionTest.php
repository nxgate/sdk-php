<?php

declare(strict_types=1);

namespace NXGate\Tests;

use NXGate\NXGateException;
use PHPUnit\Framework\TestCase;

class NXGateExceptionTest extends TestCase
{
    public function testConstructorSetsProperties(): void
    {
        $exception = new NXGateException(
            title: 'Erro de Teste',
            description: 'Descrição do erro de teste.',
            httpStatus: 400,
            code: 42,
        );

        $this->assertSame('Erro de Teste', $exception->title);
        $this->assertSame('Descrição do erro de teste.', $exception->description);
        $this->assertSame(400, $exception->httpStatus);
        $this->assertSame(42, $exception->getCode());
    }

    public function testMessageIncludesHttpStatus(): void
    {
        $exception = new NXGateException(
            title: 'Não Autorizado',
            description: 'Token inválido.',
            httpStatus: 401,
        );

        $this->assertStringContainsString('HTTP 401', $exception->getMessage());
        $this->assertStringContainsString('Não Autorizado', $exception->getMessage());
        $this->assertStringContainsString('Token inválido.', $exception->getMessage());
    }

    public function testMessageWithoutHttpStatus(): void
    {
        $exception = new NXGateException(
            title: 'Erro Local',
            description: 'Problema local.',
        );

        $this->assertStringNotContainsString('HTTP', $exception->getMessage());
        $this->assertStringContainsString('Erro Local', $exception->getMessage());
    }

    public function testFromResponseWithJsonBody(): void
    {
        $body = json_encode([
            'error' => 'invalid_client',
            'error_description' => 'Client authentication failed.',
            'code' => 1001,
        ]);

        $exception = NXGateException::fromResponse(401, $body);

        $this->assertSame('invalid_client', $exception->title);
        $this->assertSame('Client authentication failed.', $exception->description);
        $this->assertSame(401, $exception->httpStatus);
        $this->assertSame(1001, $exception->getCode());
    }

    public function testFromResponseWithStatusAndMessage(): void
    {
        $body = json_encode([
            'status' => 'error',
            'message' => 'Valor inválido.',
        ]);

        $exception = NXGateException::fromResponse(422, $body);

        $this->assertSame('error', $exception->title);
        $this->assertSame('Valor inválido.', $exception->description);
        $this->assertSame(422, $exception->httpStatus);
    }

    public function testFromResponseWithPlainTextBody(): void
    {
        $body = 'Internal Server Error';

        $exception = NXGateException::fromResponse(500, $body);

        $this->assertSame('Erro', $exception->title);
        $this->assertSame('Internal Server Error', $exception->description);
        $this->assertSame(500, $exception->httpStatus);
    }

    public function testNetworkError(): void
    {
        $exception = NXGateException::networkError('Connection timed out', 28);

        $this->assertSame('Erro de Rede', $exception->title);
        $this->assertSame('Connection timed out', $exception->description);
        $this->assertSame(0, $exception->httpStatus);
        $this->assertSame(28, $exception->getCode());
    }

    public function testMaxRetriesExceeded(): void
    {
        $exception = NXGateException::maxRetriesExceeded(503, 'Service Unavailable');

        $this->assertSame('Limite de Retentativas', $exception->title);
        $this->assertStringContainsString('Service Unavailable', $exception->description);
        $this->assertSame(503, $exception->httpStatus);
    }

    public function testExceptionIsCatchableAsException(): void
    {
        $this->expectException(\Exception::class);

        throw new NXGateException(
            title: 'Teste',
            description: 'Teste de exceção.',
        );
    }

    public function testFromResponseWithTitleAndDescription(): void
    {
        $body = json_encode([
            'title' => 'Validação',
            'description' => 'Campo obrigatório não informado.',
        ]);

        $exception = NXGateException::fromResponse(400, $body);

        $this->assertSame('Validação', $exception->title);
        $this->assertSame('Campo obrigatório não informado.', $exception->description);
    }
}
