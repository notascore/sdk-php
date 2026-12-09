<?php

// Código gerado a partir do OpenAPI da Notas Core (2026-11-28). Não edite à mão.

declare(strict_types=1);

namespace NotasCore\Recursos;

use NotasCore\Internos\Nucleo;
use NotasCore\NotasCoreErro;

class Documentos
{
    public function __construct(protected readonly Nucleo $n)
    {
    }

    /**
     * Emitir NFS-e. Pede a emissão de uma NFS-e pelo padrão nacional. Responde 202 na hora; a emissão segue em segundo plano e o resultado chega pelo webhook ou pela consulta do documento. Na vigência da reforma tributária, a Notas Core preenche NBS e o grupo IBS/CBS pela tabela oficial; a resposta traz `avisos` quando precisou escolher entre opções.
     *
     * POST /v1/nfse
     *
     * @param array{empresa: string, refExterna: string, competencia: string, codigoServico: string, descricao: string, valorCentavos: string, tomador?: array{documento: string, nome: string, email?: string, telefone?: string, endereco?: array{municipioIbge: string, cep: string, logradouro: string, numero: string, complemento?: string, bairro: string}}, ibsCbs?: array{nbs?: string, classificacao?: string, indicadorOperacao?: string, consumoFinal?: '0'|'1'}} $dados
     * @param string|null $idempotencyKey Padrão: a refExterna do pedido.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function emitirNfse(array $dados, ?string $idempotencyKey = null): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/nfse', 'caminhoParams' => [], 'consulta' => [], 'corpo' => true, 'idempotencia' => true, 'resposta' => 'json'], [], $dados, $idempotencyKey);
    }

    /**
     * Consultar documento. Estado atual da nota: RECEBIDA, ASSINADA, ENVIADA, AUTORIZADA, REJEITADA, INCERTA (a Notas Core está conferindo na SEFIN), FALHA_TECNICA, CANCELAMENTO_PEDIDO ou CANCELADA. Na rejeição, `erro` traz o código oficial da SEFIN.
     *
     * GET /v1/documentos/{id}
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function consultar(string $id): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/documentos/{id}', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$id], []);
    }

    /**
     * Listar documentos. Do mais novo para o mais antigo, paginado por cursor.
     *
     * GET /v1/documentos
     *
     * @param array{refExterna?: string, limite?: int, cursor?: string} $dados
     * @return \Generator<int, array>
     * @throws NotasCoreErro
     */
    public function listar(array $dados = []): \Generator
    {
        yield from $this->n->paginar(['metodo' => 'GET', 'caminho' => '/v1/documentos', 'caminhoParams' => [], 'consulta' => ['refExterna', 'limite', 'cursor'], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [], $dados);
    }

    /**
     * Baixar o XML da NFS-e. O XML oficial da NFS-e autorizada, exatamente como a SEFIN devolveu.
     *
     * GET /v1/documentos/{id}/xml
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return string
     * @throws NotasCoreErro
     */
    public function baixarXml(string $id): string
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/documentos/{id}/xml', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'texto'], [$id], []);
    }

    /**
     * Baixar o DANFSe (PDF). O DANFSe v2.0 da NFS-e autorizada, gerado do XML oficial no leiaute da NT SE/CGNFS-e nº 008. Nota cancelada sai com a marca "CANCELADA".
     *
     * GET /v1/documentos/{id}/pdf
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return string
     * @throws NotasCoreErro
     */
    public function baixarPdf(string $id): string
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/documentos/{id}/pdf', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'binario'], [$id], []);
    }

    /**
     * Cancelar NFS-e. Pede o cancelamento à SEFIN. A nota fica em CANCELAMENTO_PEDIDO até o evento ser registrado; o resultado chega por document.canceled ou document.cancel_rejected.
     *
     * POST /v1/documentos/{id}/cancelar
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @param array{motivo: '1'|'2'|'9', justificativa: string} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function cancelar(string $id, array $dados): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/documentos/{id}/cancelar', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => true, 'idempotencia' => false, 'resposta' => 'json'], [$id], $dados);
    }
}
