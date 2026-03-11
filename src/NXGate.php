<?php

declare(strict_types=1);

namespace NXGate;

use NXGate\Dto\BalanceResponse;
use NXGate\Dto\PixGenerateRequest;
use NXGate\Dto\PixGenerateResponse;
use NXGate\Dto\PixWithdrawRequest;
use NXGate\Dto\PixWithdrawResponse;
use NXGate\Dto\TransactionResponse;

class NXGate
{
    private const BASE_URL = 'https://api.nxgate.com.br';
    private const MAX_RETRIES = 2;
    private const INITIAL_BACKOFF_MS = 500;

    private readonly TokenManager $tokenManager;
    private readonly ?HmacSigner $hmacSigner;
    private readonly string $baseUrl;

    /**
     * Cria uma nova instância do cliente NXGATE.
     *
     * @param string      $clientId     ID do cliente OAuth2
     * @param string      $clientSecret Secret do cliente OAuth2
     * @param string|null $hmacSecret   Secret para assinatura HMAC (opcional)
     * @param string|null $baseUrl      URL base da API (opcional, para testes)
     */
    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        ?string $hmacSecret = null,
        ?string $baseUrl = null,
    ) {
        $this->baseUrl = rtrim($baseUrl ?? self::BASE_URL, '/');

        $this->hmacSigner = $hmacSecret !== null
            ? new HmacSigner($this->clientId, $hmacSecret)
            : null;

        $this->tokenManager = new TokenManager(
            clientId: $this->clientId,
            clientSecret: $this->clientSecret,
            baseUrl: $this->baseUrl,
            hmacSigner: $this->hmacSigner,
        );
    }

    /**
     * Gera uma cobrança PIX (cash-in) e retorna o QR Code.
     *
     * @throws NXGateException
     */
    public function pixGenerate(PixGenerateRequest $request): PixGenerateResponse
    {
        $data = $this->post('/pix/gerar', $request->toArray());

        return PixGenerateResponse::fromArray($data);
    }

    /**
     * Realiza um saque PIX (cash-out).
     *
     * @throws NXGateException
     */
    public function pixWithdraw(PixWithdrawRequest $request): PixWithdrawResponse
    {
        $data = $this->post('/pix/sacar', $request->toArray());

        return PixWithdrawResponse::fromArray($data);
    }

    /**
     * Consulta o saldo da conta.
     *
     * @throws NXGateException
     */
    public function getBalance(): BalanceResponse
    {
        $data = $this->get('/v1/balance');

        return BalanceResponse::fromArray($data);
    }

    /**
     * Consulta uma transação pelo tipo e ID.
     *
     * @param string $type Tipo da transação: "cash-in" ou "cash-out"
     * @param string $txId ID da transação
     *
     * @throws NXGateException
     */
    public function getTransaction(string $type, string $txId): TransactionResponse
    {
        $query = http_build_query(['type' => $type, 'txid' => $txId]);
        $data = $this->get("/v1/transactions?{$query}");

        return TransactionResponse::fromArray($data);
    }

    /**
     * Invalida o token em cache, forçando reautenticação.
     */
    public function invalidateToken(): void
    {
        $this->tokenManager->invalidate();
    }

    /**
     * Executa uma requisição GET autenticada.
     *
     * @return array<string, mixed>
     * @throws NXGateException
     */
    private function get(string $path): array
    {
        return $this->request('GET', $path);
    }

    /**
     * Executa uma requisição POST autenticada.
     *
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     * @throws NXGateException
     */
    private function post(string $path, array $body): array
    {
        return $this->request('POST', $path, $body);
    }

    /**
     * Executa uma requisição HTTP com autenticação, HMAC e retry.
     *
     * @param string                    $method Método HTTP
     * @param string                    $path   Caminho da API
     * @param array<string, mixed>|null $body   Corpo da requisição
     *
     * @return array<string, mixed> Resposta decodificada
     *
     * @throws NXGateException
     */
    private function request(string $method, string $path, ?array $body = null): array
    {
        $jsonBody = $body !== null ? json_encode($body, JSON_THROW_ON_ERROR) : '';
        $token = $this->tokenManager->getToken();

        // Separar path e query string para HMAC
        $pathForHmac = strtok($path, '?') ?: $path;

        $attempt = 0;
        $lastHttpStatus = 0;
        $lastBody = '';

        while ($attempt <= self::MAX_RETRIES) {
            if ($attempt > 0) {
                $backoffMs = self::INITIAL_BACKOFF_MS * (2 ** ($attempt - 1));
                usleep($backoffMs * 1000);
            }

            $headers = [
                'Content-Type: application/json',
                'Accept: application/json',
                "Authorization: Bearer {$token}",
            ];

            if ($this->hmacSigner !== null) {
                $hmacHeaders = $this->hmacSigner->sign($method, $pathForHmac, $jsonBody);
                foreach ($hmacHeaders as $key => $value) {
                    $headers[] = "{$key}: {$value}";
                }
            }

            $url = $this->baseUrl . $path;

            $ch = curl_init();
            $curlOptions = [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_TIMEOUT => 30,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_CUSTOMREQUEST => $method,
            ];

            if ($method === 'POST' && $jsonBody !== '') {
                $curlOptions[CURLOPT_POSTFIELDS] = $jsonBody;
            }

            curl_setopt_array($ch, $curlOptions);

            $response = curl_exec($ch);
            $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

            if ($response === false) {
                $error = curl_error($ch);
                $errno = curl_errno($ch);
                curl_close($ch);
                throw NXGateException::networkError($error, $errno);
            }

            curl_close($ch);

            $lastHttpStatus = $httpStatus;
            $lastBody = (string) $response;

            // Retry apenas em 503
            if ($httpStatus === 503 && $attempt < self::MAX_RETRIES) {
                $attempt++;
                continue;
            }

            break;
        }

        if ($lastHttpStatus === 503) {
            throw NXGateException::maxRetriesExceeded($lastHttpStatus, $lastBody);
        }

        if ($lastHttpStatus < 200 || $lastHttpStatus >= 300) {
            throw NXGateException::fromResponse($lastHttpStatus, $lastBody);
        }

        if ($lastBody === '') {
            return [];
        }

        $decoded = json_decode($lastBody, true, 512, JSON_THROW_ON_ERROR);

        return is_array($decoded) ? $decoded : [];
    }
}
