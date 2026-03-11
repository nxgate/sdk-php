<?php

declare(strict_types=1);

namespace NXGate;

class TokenManager
{
    private ?string $accessToken = null;
    private ?int $expiresAt = null;

    /** Margem de segurança em segundos para renovar o token antes do vencimento. */
    private const EXPIRY_MARGIN_SECONDS = 60;

    public function __construct(
        private readonly string $clientId,
        private readonly string $clientSecret,
        private readonly string $baseUrl,
        private readonly ?HmacSigner $hmacSigner = null,
    ) {}

    /**
     * Retorna um token válido, renovando se necessário.
     *
     * @throws NXGateException
     */
    public function getToken(): string
    {
        if ($this->isTokenValid()) {
            /** @var string $this->accessToken */
            return $this->accessToken;
        }

        $this->authenticate();

        /** @var string $this->accessToken */
        return $this->accessToken;
    }

    /**
     * Invalida o token em cache, forçando uma nova autenticação na próxima chamada.
     */
    public function invalidate(): void
    {
        $this->accessToken = null;
        $this->expiresAt = null;
    }

    /**
     * Verifica se o token atual é válido.
     */
    private function isTokenValid(): bool
    {
        if ($this->accessToken === null || $this->expiresAt === null) {
            return false;
        }

        return time() < ($this->expiresAt - self::EXPIRY_MARGIN_SECONDS);
    }

    /**
     * Realiza a autenticação OAuth2 via client_credentials.
     *
     * @throws NXGateException
     */
    private function authenticate(): void
    {
        $url = $this->baseUrl . '/oauth2/token';
        $body = json_encode([
            'grant_type' => 'client_credentials',
            'client_id' => $this->clientId,
            'client_secret' => $this->clientSecret,
        ], JSON_THROW_ON_ERROR);

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
        ];

        if ($this->hmacSigner !== null) {
            $hmacHeaders = $this->hmacSigner->sign('POST', '/oauth2/token', $body);
            foreach ($hmacHeaders as $key => $value) {
                $headers[] = "{$key}: {$value}";
            }
        }

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 30,
            CURLOPT_CONNECTTIMEOUT => 10,
        ]);

        $response = curl_exec($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);

        if ($response === false) {
            $error = curl_error($ch);
            $errno = curl_errno($ch);
            curl_close($ch);
            throw NXGateException::networkError($error, $errno);
        }

        curl_close($ch);

        if ($httpStatus < 200 || $httpStatus >= 300) {
            throw NXGateException::fromResponse($httpStatus, (string) $response);
        }

        /** @var string $response */
        $data = json_decode($response, true, 512, JSON_THROW_ON_ERROR);

        if (!isset($data['access_token'])) {
            throw new NXGateException(
                title: 'Erro de Autenticação',
                description: 'Resposta do servidor não contém access_token.',
                httpStatus: $httpStatus,
            );
        }

        $this->accessToken = (string) $data['access_token'];
        $expiresIn = (int) ($data['expires_in'] ?? 3600);
        $this->expiresAt = time() + $expiresIn;
    }
}
