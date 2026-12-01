<?php

declare(strict_types=1);

namespace NotasCore;

use NotasCore\Recursos\Documentos as DocumentosGerado;

/**
 * Documentos, com o ajudante `aguardar`.
 */
final class Documentos extends DocumentosGerado
{
    private const ESTADOS_FINAIS = ['AUTORIZADA', 'REJEITADA', 'CANCELADA'];

    /**
     * Espera o documento chegar a AUTORIZADA, REJEITADA ou CANCELADA, consultando a cada `$intervalo`
     * segundos até `$tempoLimite`. Prefira o webhook em produção.
     *
     * @return array<string, mixed>
     * @throws NotasCoreErro
     */
    public function aguardar(string $id, float $intervalo = 2.0, float $tempoLimite = 120.0): array
    {
        $fim = microtime(true) + $tempoLimite;
        while (true) {
            $d = $this->consultar($id);
            if (in_array($d['estado'], self::ESTADOS_FINAIS, true)) {
                return $d;
            }
            if (microtime(true) >= $fim) {
                throw new NotasCoreErro(0, 'tempo_esgotado', 'O documento não chegou a um estado final no prazo', 'Estado atual: ' . $d['estado'] . '.');
            }
            usleep((int) ($intervalo * 1_000_000));
        }
    }
}
