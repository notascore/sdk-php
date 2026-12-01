<?php

declare(strict_types=1);

namespace NotasCore\Internos;

/**
 * Falha de transporte (conexão, DNS, tempo esgotado). O transporte de testes pode lançá-la.
 */
final class FalhaDeRede extends \RuntimeException
{
}
