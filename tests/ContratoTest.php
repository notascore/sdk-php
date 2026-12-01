<?php

declare(strict_types=1);

namespace NotasCore\Testes;

use NotasCore\NotasCore;
use NotasCore\NotasCoreErro;
use PHPUnit\Framework\TestCase;

/** Contrato contra a HML (ADR 015), com a conta de teste sdk-testes. NOTASCORE_CHAVE_TESTE=ns_hml_… */
final class ContratoTest extends TestCase
{
    public function testContrato(): void
    {
        $chave = getenv('NOTASCORE_CHAVE_TESTE');
        if (!$chave) {
            self::markTestSkipped('sem NOTASCORE_CHAVE_TESTE');
        }
        $nc = new NotasCore($chave);
        $ref = 'sdk-php-' . (int) (microtime(true) * 1000);
        $e = $nc->empresas->salvar('sdk-teste', ['cnpj' => '70.344.288/0001-05', 'razaoSocial' => 'SPEMM TECNOLOGIAS LTDA', 'municipioIbge' => '4106902', 'regime' => 'SIMPLES_ME_EPP', 'aliquotaSimples' => '15.50', 'numeracao' => ['serie' => '9001', 'proximo' => '1']]);
        self::assertSame('9001', $e['serieDps']);
        $pedido = ['empresa' => 'sdk-teste', 'refExterna' => $ref, 'competencia' => (new \DateTimeImmutable('now', new \DateTimeZone('America/Fortaleza')))->format('Y-m-d'), 'codigoServico' => '040101', 'descricao' => 'Teste de contrato do SDK de PHP', 'valorCentavos' => '100'];
        $d = $nc->documentos->emitirNfse($pedido);
        self::assertSame('RECEBIDA', $d['estado']);
        self::assertSame($d['id'], $nc->documentos->emitirNfse($pedido)['id']);
        self::assertSame($ref, $nc->documentos->consultar($d['id'])['refExterna']);
        $ids = array_map(fn ($x) => $x['id'], iterator_to_array($nc->documentos->listar(['refExterna' => $ref]), false));
        self::assertSame([$d['id']], $ids);
        try {
            $nc->documentos->emitirNfse(['refExterna' => $ref . '-x', 'valorCentavos' => 'abc'] + $pedido);
            self::fail('devia lançar');
        } catch (NotasCoreErro $x) {
            self::assertSame(422, $x->status);
            self::assertSame('validacao', $x->codigo);
        }
    }
}
