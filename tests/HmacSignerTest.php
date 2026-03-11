<?php

declare(strict_types=1);

namespace NXGate\Tests;

use NXGate\HmacSigner;
use PHPUnit\Framework\TestCase;

class HmacSignerTest extends TestCase
{
    private HmacSigner $signer;

    protected function setUp(): void
    {
        $this->signer = new HmacSigner(
            clientId: 'test_client_id',
            hmacSecret: 'test_secret_key',
        );
    }

    public function testSignReturnsAllRequiredHeaders(): void
    {
        $headers = $this->signer->sign('POST', '/pix/gerar', '{"valor":100}');

        $this->assertArrayHasKey('X-Client-ID', $headers);
        $this->assertArrayHasKey('X-HMAC-Signature', $headers);
        $this->assertArrayHasKey('X-HMAC-Timestamp', $headers);
        $this->assertArrayHasKey('X-HMAC-Nonce', $headers);
    }

    public function testSignSetsCorrectClientId(): void
    {
        $headers = $this->signer->sign('POST', '/pix/gerar', '{}');

        $this->assertSame('test_client_id', $headers['X-Client-ID']);
    }

    public function testSignProducesDeterministicSignatureWithFixedInputs(): void
    {
        $timestamp = '2026-01-15T12:00:00Z';
        $nonce = 'fixed_nonce_value';
        $body = '{"valor":100}';

        $headers1 = $this->signer->sign('POST', '/pix/gerar', $body, $timestamp, $nonce);
        $headers2 = $this->signer->sign('POST', '/pix/gerar', $body, $timestamp, $nonce);

        $this->assertSame($headers1['X-HMAC-Signature'], $headers2['X-HMAC-Signature']);
    }

    public function testSignProducesDifferentSignaturesForDifferentBodies(): void
    {
        $timestamp = '2026-01-15T12:00:00Z';
        $nonce = 'fixed_nonce_value';

        $headers1 = $this->signer->sign('POST', '/pix/gerar', '{"valor":100}', $timestamp, $nonce);
        $headers2 = $this->signer->sign('POST', '/pix/gerar', '{"valor":200}', $timestamp, $nonce);

        $this->assertNotSame($headers1['X-HMAC-Signature'], $headers2['X-HMAC-Signature']);
    }

    public function testSignProducesDifferentSignaturesForDifferentMethods(): void
    {
        $timestamp = '2026-01-15T12:00:00Z';
        $nonce = 'fixed_nonce_value';

        $headers1 = $this->signer->sign('GET', '/v1/balance', '', $timestamp, $nonce);
        $headers2 = $this->signer->sign('POST', '/v1/balance', '', $timestamp, $nonce);

        $this->assertNotSame($headers1['X-HMAC-Signature'], $headers2['X-HMAC-Signature']);
    }

    public function testSignatureIsValidBase64(): void
    {
        $headers = $this->signer->sign('POST', '/pix/gerar', '{"test":true}');

        $decoded = base64_decode($headers['X-HMAC-Signature'], true);
        $this->assertNotFalse($decoded);
        $this->assertSame(32, strlen($decoded)); // SHA-256 = 32 bytes
    }

    public function testSignMethodIsUppercased(): void
    {
        $timestamp = '2026-01-15T12:00:00Z';
        $nonce = 'fixed_nonce';

        $headers1 = $this->signer->sign('post', '/pix/gerar', '{}', $timestamp, $nonce);
        $headers2 = $this->signer->sign('POST', '/pix/gerar', '{}', $timestamp, $nonce);

        $this->assertSame($headers1['X-HMAC-Signature'], $headers2['X-HMAC-Signature']);
    }

    public function testSignUsesProvidedTimestampAndNonce(): void
    {
        $timestamp = '2026-03-01T10:30:00Z';
        $nonce = 'my_custom_nonce';

        $headers = $this->signer->sign('GET', '/v1/balance', '', $timestamp, $nonce);

        $this->assertSame($timestamp, $headers['X-HMAC-Timestamp']);
        $this->assertSame($nonce, $headers['X-HMAC-Nonce']);
    }

    public function testSignGeneratesUniqueNonceWhenNotProvided(): void
    {
        $headers1 = $this->signer->sign('GET', '/v1/balance');
        $headers2 = $this->signer->sign('GET', '/v1/balance');

        $this->assertNotSame($headers1['X-HMAC-Nonce'], $headers2['X-HMAC-Nonce']);
    }

    public function testSignatureMatchesExpectedValue(): void
    {
        $timestamp = '2026-01-15T12:00:00Z';
        $nonce = 'testnonce123';
        $body = '{"valor":100}';

        // Construir o payload esperado
        $payload = "POST\n/pix/gerar\n{$timestamp}\n{$nonce}\n{$body}";
        $expectedSignature = base64_encode(
            hash_hmac('sha256', $payload, 'test_secret_key', true)
        );

        $headers = $this->signer->sign('POST', '/pix/gerar', $body, $timestamp, $nonce);

        $this->assertSame($expectedSignature, $headers['X-HMAC-Signature']);
    }
}
