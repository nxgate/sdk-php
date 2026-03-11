<?php

declare(strict_types=1);

namespace NXGate\Dto;

class PixGenerateRequest
{
    /**
     * @param float            $valor              Valor da cobrança em reais
     * @param string           $nomePagador        Nome do pagador
     * @param string           $documentoPagador   CPF ou CNPJ do pagador
     * @param bool|null        $forcarPagador      Forçar dados do pagador
     * @param string|null      $emailPagador       E-mail do pagador
     * @param string|null      $celular            Celular do pagador
     * @param string|null      $descricao          Descrição da cobrança
     * @param string|null      $webhook            URL de webhook para notificações
     * @param string|null      $magicId            Identificador externo
     * @param string|null      $apiKey             Chave de API
     * @param SplitUser[]|null $splitUsers         Usuários para split de pagamento
     */
    public function __construct(
        public readonly float $valor,
        public readonly string $nomePagador,
        public readonly string $documentoPagador,
        public readonly ?bool $forcarPagador = null,
        public readonly ?string $emailPagador = null,
        public readonly ?string $celular = null,
        public readonly ?string $descricao = null,
        public readonly ?string $webhook = null,
        public readonly ?string $magicId = null,
        public readonly ?string $apiKey = null,
        public readonly ?array $splitUsers = null,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'valor' => $this->valor,
            'nome_pagador' => $this->nomePagador,
            'documento_pagador' => $this->documentoPagador,
        ];

        if ($this->forcarPagador !== null) {
            $data['forcar_pagador'] = $this->forcarPagador;
        }
        if ($this->emailPagador !== null) {
            $data['email_pagador'] = $this->emailPagador;
        }
        if ($this->celular !== null) {
            $data['celular'] = $this->celular;
        }
        if ($this->descricao !== null) {
            $data['descricao'] = $this->descricao;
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
        if ($this->splitUsers !== null) {
            $data['split_users'] = array_map(
                fn(SplitUser $user) => $user->toArray(),
                $this->splitUsers,
            );
        }

        return $data;
    }
}
