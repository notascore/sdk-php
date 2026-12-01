<?php

declare(strict_types=1);

namespace NotasCore;

/**
 * Erro da API (Problem Details com `codigo` estável) ou do próprio SDK (status 0).
 */
final class NotasCoreErro extends \RuntimeException
{
    /**
     * @param list<array{campo: string, mensagem: string}>|null $campos
     * @param array<string, mixed>|null $corpo
     */
    public function __construct(
        public readonly int $status,
        public readonly string $codigo,
        public readonly string $titulo,
        public readonly ?string $detalhe = null,
        public readonly ?array $campos = null,
        public readonly ?array $corpo = null,
    ) {
        parent::__construct($detalhe !== null ? $titulo . ': ' . $detalhe : $titulo, $status);
    }
}
