<?php

// Código gerado a partir do OpenAPI da Notas Core (2026-11-28). Não edite à mão.

declare(strict_types=1);

namespace NotasCore\Recursos;

use NotasCore\Internos\Nucleo;
use NotasCore\NotasCoreErro;

class Exportacoes
{
    public function __construct(protected readonly Nucleo $n)
    {
    }

    /**
     * Resumo do mês. Quantidades e valores das notas do mês, sem os XMLs.
     *
     * GET /v1/empresas/{refExterna}/exportacoes/{competencia}
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @param string $competencia Mês no formato AAAA-MM.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function resumo(string $refExterna, string $competencia): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/empresas/{refExterna}/exportacoes/{competencia}', 'caminhoParams' => ['refExterna', 'competencia'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna, $competencia], []);
    }

    /**
     * Resumo do mês em PDF. O mesmo resumo em PDF, para anexar ao e-mail do contador.
     *
     * GET /v1/empresas/{refExterna}/exportacoes/{competencia}/resumo.pdf
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @param string $competencia Mês no formato AAAA-MM.
     * @return string
     * @throws NotasCoreErro
     */
    public function resumoPdf(string $refExterna, string $competencia): string
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/empresas/{refExterna}/exportacoes/{competencia}/resumo.pdf', 'caminhoParams' => ['refExterna', 'competencia'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'binario'], [$refExterna, $competencia], []);
    }

    /**
     * Criar link do pacote do mês. Cria o link do ZIP com os XMLs, o CSV e o resumo do mês. O link é o único segredo: quem o tem baixa até expirar. O `token` vem à parte para você montar o link no seu domínio.
     *
     * POST /v1/empresas/{refExterna}/exportacoes
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @param array{competencia: string, finalidade?: 'PAINEL'|'CONTADOR', validadeHoras?: int} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function criar(string $refExterna, array $dados): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/empresas/{refExterna}/exportacoes', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => true, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], $dados);
    }

    /**
     * Revogar links do pacote. Revoga na hora os links ainda válidos da empresa (ex.: o contador mudou).
     *
     * POST /v1/empresas/{refExterna}/exportacoes/revogar
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @param array{finalidade?: 'PAINEL'|'CONTADOR'} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function revogar(string $refExterna, array $dados = []): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/empresas/{refExterna}/exportacoes/revogar', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => true, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], $dados);
    }
}
