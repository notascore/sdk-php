<?php

// Código gerado a partir do OpenAPI da Notas Core (2026-11-28). Não edite à mão.

declare(strict_types=1);

namespace NotasCore\Recursos;

use NotasCore\Internos\Nucleo;
use NotasCore\NotasCoreErro;

class Webhooks
{
    public function __construct(protected readonly Nucleo $n)
    {
    }

    /**
     * Criar destino de webhook. Cadastra um endereço https para receber os eventos. O `segredo` da assinatura aparece só nesta resposta: guarde no seu cofre.
     *
     * POST /v1/webhooks
     *
     * @param array{url: string, eventos?: list<'document.authorized'|'document.rejected'|'document.canceled'|'document.cancel_rejected'|'document.reconciliation_required'|'certificate.activated'|'certificate.expiring'|'certificate.revoked'|'webhook.test'>} $dados
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function criar(array $dados): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/webhooks', 'caminhoParams' => [], 'consulta' => [], 'corpo' => true, 'idempotencia' => false, 'resposta' => 'json'], [], $dados);
    }

    /**
     * Listar destinos. Os destinos cadastrados neste ambiente (sem o segredo).
     *
     * GET /v1/webhooks
     *
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function listar(): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/webhooks', 'caminhoParams' => [], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [], []);
    }

    /**
     * Apagar destino. Desativa o destino: ele deixa de receber eventos.
     *
     * DELETE /v1/webhooks/{id}
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return void
     * @throws NotasCoreErro
     */
    public function apagar(string $id): void
    {
        $this->n->chamar(['metodo' => 'DELETE', 'caminho' => '/v1/webhooks/{id}', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'vazio'], [$id], []);
    }

    /**
     * Girar o segredo. Gera um segredo novo na hora (exibido uma vez); o antigo deixa de valer.
     *
     * POST /v1/webhooks/{id}/rotacionar-segredo
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function rotacionarSegredo(string $id): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/webhooks/{id}/rotacionar-segredo', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$id], []);
    }

    /**
     * Enviar evento de teste. Envia o evento webhook.test ao destino. Nunca gera documento fiscal.
     *
     * POST /v1/webhooks/{id}/teste
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function testar(string $id): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/webhooks/{id}/teste', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$id], []);
    }

    /**
     * Listar entregas. As 50 entregas mais recentes do destino, com o estado e a última resposta.
     *
     * GET /v1/webhooks/{id}/entregas
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function listarEntregas(string $id): array
    {
        return $this->n->chamar(['metodo' => 'GET', 'caminho' => '/v1/webhooks/{id}/entregas', 'caminhoParams' => ['id'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$id], []);
    }

    /**
     * Reenviar entrega. Reenvia uma entrega que FALHOU: o mesmo evento, com o mesmo id.
     *
     * POST /v1/webhooks/{id}/entregas/{entregaId}/reenviar
     *
     * @param string $id Id (UUID) devolvido na criação.
     * @param string $entregaId Id da entrega (da listagem de entregas).
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function reenviarEntrega(string $id, string $entregaId): array
    {
        return $this->n->chamar(['metodo' => 'POST', 'caminho' => '/v1/webhooks/{id}/entregas/{entregaId}/reenviar', 'caminhoParams' => ['id', 'entregaId'], 'consulta' => [], 'corpo' => false, 'idempotencia' => false, 'resposta' => 'json'], [$id, $entregaId], []);
    }
}
