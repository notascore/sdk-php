<?php

// Código gerado a partir do OpenAPI da Notas Core (2026-11-28). Não edite à mão.

declare(strict_types=1);

namespace NotasCore\Recursos;

use NotasCore\Internos\Nucleo;
use NotasCore\NotasCoreErro;

class Certificado
{
    public function __construct(protected readonly Nucleo $n)
    {
    }

    /**
     * Gerar link para enviar o certificado. Gera um link de uso único para o cliente enviar o certificado A1 na página da Notas Core. O seu sistema nunca toca no certificado.
     *
     * POST /v1/empresas/{refExterna}/link-certificado
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function criarLink(string $refExterna): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/empresas/{refExterna}/link-certificado', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], []);
    }

    /**
     * Consultar certificado. `pronta` diz se a empresa já pode emitir (certificado ativo e dentro da validade).
     *
     * GET /v1/empresas/{refExterna}/certificado
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function consultar(string $refExterna): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/empresas/{refExterna}/certificado', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], []);
    }
}
