<?php

declare(strict_types=1);

namespace NotasCore\Testes;

use NotasCore\Internos\FalhaDeRede;
use NotasCore\NotasCore;
use NotasCore\NotasCoreErro;
use PHPUnit\Framework\TestCase;

final class UnidadeTest extends TestCase
{
    private const DOC = ['id' => 'd1', 'refExterna' => 'p1', 'estado' => 'RECEBIDA', 'numeroNfse' => null];

    /** @var list<array{metodo: string, url: string, cab: array<string, string>, corpo: ?string}> */
    private array $pedidos = [];
    /** @var list<float> */
    private array $esperas = [];

    /** @param list<array{0: int, 1: mixed, 2?: array<string, string>}|\Throwable> $respostas */
    private function cliente(array $respostas): NotasCore
    {
        $this->pedidos = [];
        $this->esperas = [];
        return new NotasCore(
            'ns_hml_abc',
            transporte: function (string $metodo, string $url, array $cab, ?string $corpo) use (&$respostas): array {
                $this->pedidos[] = ['metodo' => $metodo, 'url' => $url, 'cab' => $cab, 'corpo' => $corpo];
                $r = array_shift($respostas);
                if ($r instanceof \Throwable) {
                    throw $r;
                }
                return ['status' => $r[0], 'cabecalhos' => $r[2] ?? [], 'corpo' => is_string($r[1]) ? $r[1] : json_encode($r[1])];
            },
            dormir: function (float $s): void {
                $this->esperas[] = $s;
            },
        );
    }

    public function testAmbientePeloPrefixo(): void
    {
        self::assertSame('homologacao', (new NotasCore('ns_hml_x'))->ambiente);
        self::assertSame('producao', (new NotasCore('ns_prd_x'))->ambiente);
        $this->expectException(\InvalidArgumentException::class);
        new NotasCore('');
    }

    public function testEmitirComChaveEIdempotencia(): void
    {
        $nc = $this->cliente([[202, self::DOC]]);
        $d = $nc->documentos->emitirNfse(['empresa' => 'e', 'refExterna' => 'p1', 'competencia' => '2026-11-27', 'codigoServico' => '010501', 'descricao' => 'x', 'valorCentavos' => '100']);
        self::assertSame('d1', $d['id']);
        $p = $this->pedidos[0];
        self::assertSame('POST', $p['metodo']);
        self::assertSame('https://api-dev.notascore.com.br/v1/nfse', $p['url']);
        self::assertSame('Bearer ns_hml_abc', $p['cab']['Authorization']);
        self::assertSame('p1', $p['cab']['Idempotency-Key']);
        self::assertSame('100', json_decode($p['corpo'], true)['valorCentavos']);
    }

    public function testCaminhoCodificadoEConsulta(): void
    {
        $nc = $this->cliente([[200, ['serie' => '1']], [200, ['itens' => [], 'proximoCursor' => null]]]);
        $nc->empresas->consultarNumeracao('minha empresa');
        iterator_to_array($nc->documentos->listar(['refExterna' => 'p 1', 'limite' => 5]));
        self::assertSame('https://api-dev.notascore.com.br/v1/empresas/minha%20empresa/numeracao', $this->pedidos[0]['url']);
        self::assertSame('https://api-dev.notascore.com.br/v1/documentos?refExterna=p%201&limite=5', $this->pedidos[1]['url']);
    }

    public function testRepeticoesSoQuandoSeguro(): void
    {
        $nc = $this->cliente([[503, []], new FalhaDeRede('rede'), [200, self::DOC]]);
        $nc->documentos->consultar('d1');
        self::assertCount(3, $this->pedidos);
        $nc = $this->cliente([[503, ['codigo' => 'erro_interno', 'title' => 'Erro interno']]]);
        try {
            $nc->documentos->cancelar('d1', ['motivo' => '1', 'justificativa' => str_repeat('x', 20)]);
            self::fail('devia lançar');
        } catch (NotasCoreErro $e) {
            self::assertSame(503, $e->status);
        }
        self::assertCount(1, $this->pedidos);
    }

    public function testRetryAfterNo429(): void
    {
        $nc = $this->cliente([[429, ['codigo' => 'limite_de_requisicoes'], ['retry-after' => '3']], [200, self::DOC]]);
        $nc->documentos->cancelar('d1', ['motivo' => '1', 'justificativa' => str_repeat('x', 20)]);
        self::assertCount(2, $this->pedidos);
        self::assertSame([3.0], $this->esperas);
    }

    public function testErroTipado(): void
    {
        $nc = $this->cliente([[422, ['title' => 'Dados inválidos', 'codigo' => 'validacao', 'campos' => [['campo' => 'valorCentavos', 'mensagem' => 'só dígitos']]]]]);
        try {
            $nc->empresas->consultar('x');
            self::fail('devia lançar');
        } catch (NotasCoreErro $e) {
            self::assertSame('validacao', $e->codigo);
            self::assertSame('valorCentavos', $e->campos[0]['campo']);
        }
    }

    public function testPaginacaoXmlEAguardar(): void
    {
        $nc = $this->cliente([
            [200, ['itens' => [['id' => 'a'], ['id' => 'b']], 'proximoCursor' => 'b']],
            [200, ['itens' => [['id' => 'c']], 'proximoCursor' => null]],
            [200, '<NFSe/>'],
            [200, self::DOC],
            [200, ['estado' => 'AUTORIZADA', 'numeroNfse' => '12'] + self::DOC],
        ]);
        $ids = array_map(fn ($d) => $d['id'], iterator_to_array($nc->documentos->listar(), false));
        self::assertSame(['a', 'b', 'c'], $ids);
        self::assertStringContainsString('cursor=b', $this->pedidos[1]['url']);
        self::assertSame('<NFSe/>', $nc->documentos->baixarXml('d1'));
        self::assertSame('12', $nc->documentos->aguardar('d1', intervalo: 0.0)['numeroNfse']);
    }

    public function testDanfseEmBytes(): void
    {
        $nc = $this->cliente([[200, '%PDF-1', ['content-type' => 'application/pdf']]]);
        self::assertSame('%PDF-1', $nc->documentos->baixarPdf('d1'));
        self::assertStringEndsWith('/v1/documentos/d1/pdf', $this->pedidos[0]['url']);
    }

    public function testCnpjEMunicipios(): void
    {
        $nc = $this->cliente([
            [200, '{"cnpj":"70344288000105","municipioIbge":"2111300","regime":null}'],
            [200, '{"itens":[{"codigoIbge":"2111300","nome":"São Luís","uf":"MA","rotulo":"São Luís/MA"}]}'],
        ]);
        self::assertSame('2111300', $nc->empresas->consultarCnpj('70344288000105')['municipioIbge']);
        self::assertSame('São Luís/MA', $nc->empresas->buscarMunicipios(['busca' => 'sao luis', 'uf' => 'MA'])['itens'][0]['rotulo']);
        self::assertStringEndsWith('/v1/cnpj/70344288000105', $this->pedidos[0]['url']);
        self::assertStringContainsString('/v1/municipios?', $this->pedidos[1]['url']);
        self::assertStringContainsString('busca=sao', $this->pedidos[1]['url']);
        self::assertStringContainsString('uf=MA', $this->pedidos[1]['url']);
    }

    public function testAssinaturaDoWebhook(): void
    {
        [$segredo, $corpo, $agora] = ['whsec_teste', '{"id":"e1"}', 1_800_000_000];
        $cab = 't=' . $agora . ',v1=' . hash_hmac('sha256', $agora . '.' . $corpo, $segredo);
        self::assertTrue(NotasCore::verificarAssinatura($segredo, $corpo, $cab, agora: $agora));
        self::assertFalse(NotasCore::verificarAssinatura($segredo, $corpo . ' ', $cab, agora: $agora));
        self::assertFalse(NotasCore::verificarAssinatura('outro', $corpo, $cab, agora: $agora));
        self::assertFalse(NotasCore::verificarAssinatura($segredo, $corpo, $cab, agora: $agora + 301));
        self::assertFalse(NotasCore::verificarAssinatura($segredo, $corpo, null, agora: $agora));
    }
}
