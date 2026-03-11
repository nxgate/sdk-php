<?php

declare(strict_types=1);

namespace NXGate\Dto;

use NXGate\PixKeyType;

class PixWithdrawRequest
{
    /**
     * @param float       $valor      Valor do saque em reais
     * @param string      $chavePix   Chave PIX de destino
     * @param PixKeyType  $tipoChave  Tipo da chave PIX
     * @param string|null $documento   Documento do destinatário
     * @param string|null $webhook    URL de webhook para notificações
     * @param string|null $magicId    Identificador externo
     * @param string|null $apiKey     Chave de API
     */
    public function __construct(
        public readonly float $valor,
        public readonly string $chavePix,
        public readonly PixKeyType $tipoChave,
        public readonly ?string $documento = null,
        public readonly ?string $webhook = null,
        public readonly ?string $magicId = null,
        public readonly ?string $apiKey = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'valor' => $this->valor,
            'chave_pix' => $this->chavePix,
            'tipo_chave' => $this->tipoChave->value,
        ];

        if ($this->documento !== null) {
            $data['documento'] = $this->documento;
        }
        if ($this->webhook !== null) {
            $data['webhook'] = $this->webhook;
        }
        if ($this->magicId !== null) {
            $data['magic_id'] = $this->magicId;
        }
        if ($this->apiKey !== null) {
            $data['api_key'] = $this->apiKey;
        }

        return $data;
    }
}
