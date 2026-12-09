<?php

// Código gerado a partir do OpenAPI da Notas Core (2026-11-28). Não edite à mão.

declare(strict_types=1);

namespace NotasCore\Recursos;

use NotasCore\Internos\Nucleo;
use NotasCore\NotasCoreErro;

class Empresas
{
    public function __construct(protected readonly Nucleo $n)
    {
    }

    /**
     * Cadastrar ou atualizar empresa. Uma conta pode ter muitas empresas (CNPJs), cada uma pela sua refExterna. No cadastro, informe a série e o próximo número da DPS; a série não muda depois. Os campos da reforma tributária são opcionais: vazios, vale a tabela oficial.
     *
     * PUT /v1/empresas/{refExterna}
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @param array{cnpj: string, razaoSocial: string, municipioIbge: string, regime: 'SIMPLES_ME_EPP'|'MEI'|'NORMAL', regimeEspecial?: '0'|'1'|'2'|'3'|'4'|'5'|'6'|'9', inscricaoMunicipal?: string, aliquotaSimples?: string, atividadeSimples?: '7'|'8'|'9'|'10'|'11'|'12'|'13'|'14'|'90', regimeIbsCbs?: '1'|'2'|'3', nbsPadrao?: string, numeracao?: array{serie: string, proximo: string}} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function salvar(string $refExterna, array $dados): array
    {
        return $this->n->chamar(['metodo' => 'PUT', 'caminho' => '/v1/empresas/{refExterna}', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => true, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], $dados);
    }

    /**
     * Consultar empresa. Os dados cadastrados da empresa.
     *
     * GET /v1/empresas/{refExterna}
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function consultar(string $refExterna): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/empresas/{refExterna}', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], []);
    }

    /**
     * Consultar numeração da DPS. O próximo número e o primeiro número livre na SEFIN a partir dele. `consulta` é ok, inconclusiva (SEFIN ou certificado indisponível) ou esgotada (outro sistema emitindo na mesma série).
     *
     * GET /v1/empresas/{refExterna}/numeracao
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function consultarNumeracao(string $refExterna): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/empresas/{refExterna}/numeracao', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], []);
    }

    /**
     * Avançar a numeração da DPS. Avança o próximo número (nunca volta). No máximo 1000000 números por ajuste.
     *
     * PUT /v1/empresas/{refExterna}/numeracao
     *
     * @param string $refExterna Sua referência da empresa (a mesma do cadastro).
     * @param array{proximo: string} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function ajustarNumeracao(string $refExterna, array $dados): array
    {
        return $this->n->chamar(['metodo' => 'PUT', 'caminho' => '/v1/empresas/{refExterna}/numeracao', 'caminhoParams' => ['refExterna'], 'consulta' => [], 'corpo' => true, 'idempotencia' => false, 'resposta' => 'json'], [$refExterna], $dados);
    }

    /**
     * Consultar CNPJ na Receita. Dados públicos do cadastro na Receita para preencher o cadastro da empresa: razão social, situação, município (com o código IBGE) e regime. O `regime` só vem quando a fonte confirma; empresa aberta há pouco costuma vir com `null`, e aí quem cadastra escolhe.
     *
     * GET /v1/cnpj/{cnpj}
     *
     * @param string $cnpj CNPJ consultado, com ou sem pontuação.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function consultarCnpj(string $cnpj): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/cnpj/{cnpj}', 'caminhoParams' => ['cnpj'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$cnpj], []);
    }

    /**
     * Buscar município pelo nome. Municípios do IBGE pelo nome, sem acento e sem diferença de maiúsculas, para a pessoa escolher a cidade e o sistema guardar o `codigoIbge` do cadastro da empresa. Até 20 itens: primeiro os que começam com o texto. Com `codigo`, devolve só aquele município (para mostrar o nome de um código já salvo).
     *
     * GET /v1/municipios
     *
     * @param array{busca?: string, uf?: string, codigo?: string} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function buscarMunicipios(array $dados = []): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/municipios', 'caminhoParams' => [], 'consulta' => ['busca', 'uf', 'codigo'], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [], $dados);
    }
}
