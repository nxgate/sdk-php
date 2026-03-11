<?php

declare(strict_types=1);

namespace NXGate;

enum PixKeyType: string
{
    case CPF = 'CPF';
    case CNPJ = 'CNPJ';
    case PHONE = 'PHONE';
    case EMAIL = 'EMAIL';
    case RANDOM = 'RANDOM';
}
