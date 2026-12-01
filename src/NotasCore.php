<?php

declare(strict_types=1);

namespace NotasCore;

use NotasCore\Internos\Nucleo;
use NotasCore\Recursos\Certificado;
use NotasCore\Recursos\Empresas;
use NotasCore\Recursos\Exportacoes;
use NotasCore\Recursos\Webhooks;

/**
 * Cliente da API da Notas Core.
 *
 *     $nc = new NotasCore(getenv('NOTASCORE_CHAVE')); // ns_hml_… ou ns_prd_…
 *     $doc = $nc->documentos->emitirNfse([...]);
 *     $final = $nc->documentos->aguardar($doc['id']);
 */
final class NotasCore
{
    public const VERSAO = Nucleo::VERSAO;
    public const URL_HOMOLOGACAO = 'https://api-dev.notascore.com.br';
    public const URL_PRODUCAO = 'https://api.notascore.com.br';

    /** "homologacao" ou "producao". */
    public readonly string $ambiente;
    public readonly Documentos $documentos;
    public readonly Empresas $empresas;
    public readonly Certificado $certificado;
    public readonly Exportacoes $exportacoes;
    public readonly Webhooks $webhooks;

    /**
     * @param string|null $ambiente Padrão: deduzido do prefixo da chave (ns_prd_ é produção).
     * @param string|null $urlBase Endereço da API (testes ou proxy).
     * @param float $tempoLimite Segundos por tentativa.
     * @param int $tentativas Novas tentativas além da primeira.
     * @param callable|null $transporte Só para testes.
     * @param callable|null $dormir Só para testes.
     */
    public function __construct(
        string $chave,
        ?string $ambiente = null,
        ?string $urlBase = null,
        float $tempoLimite = 30.0,
        int $tentativas = 2,
        ?callable $transporte = null,
        ?callable $dormir = null,
    ) {
        if ($chave === '') {
            throw new \InvalidArgumentException('Informe a chave de API.');
        }
        $this->ambiente = $ambiente ?? (str_starts_with($chave, 'ns_prd_') ? 'producao' : 'homologacao');
        if (!in_array($this->ambiente, ['homologacao', 'producao'], true)) {
            throw new \InvalidArgumentException("ambiente deve ser 'homologacao' ou 'producao'.");
        }
        $base = rtrim($urlBase ?? ($this->ambiente === 'producao' ? self::URL_PRODUCAO : self::URL_HOMOLOGACAO), '/');
        $n = new Nucleo($chave, $base, $tempoLimite, $tentativas, $transporte, $dormir);
        $this->documentos = new Documentos($n);
        $this->empresas = new Empresas($n);
        $this->certificado = new Certificado($n);
        $this->exportacoes = new Exportacoes($n);
        $this->webhooks = new Webhooks($n);
    }

    /**
     * Confere o cabeçalho NotasCore-Assinatura (t=<unix>,v1=<hex>) de um webhook: HMAC-SHA256 do
     * segredo sobre "t.corpoBruto", com tolerância de 5 minutos. Use o corpo BRUTO (php://input).
     */
    public static function verificarAssinatura(string $segredo, string $corpoBruto, ?string $cabecalho, int $tolerancia = 300, ?int $agora = null): bool
    {
        if ($cabecalho === null || $cabecalho === '') {
            return false;
        }
        $p = [];
        foreach (explode(',', $cabecalho) as $parte) {
            $kv = explode('=', trim($parte), 2);
            if (count($kv) === 2) {
                $p[$kv[0]] = $kv[1];
            }
        }
        $t = $p['t'] ?? '';
        $v1 = $p['v1'] ?? '';
        if (!ctype_digit($t) || $v1 === '') {
            return false;
        }
        if (abs(($agora ?? time()) - (int) $t) > $tolerancia) {
            return false;
        }
        return hash_equals(hash_hmac('sha256', $t . '.' . $corpoBruto, $segredo), $v1);
    }
}
