<?php

declare(strict_types=1);

namespace NotasCore\Internos;

use NotasCore\NotasCoreErro;

/**
 * HTTP, autenticação, novas tentativas, erros e paginação (ADR 015). Uso interno do SDK.
 *
 * @internal
 */
final class Nucleo
{
    public const VERSAO = '0.1.0';

    /** @var callable(string, string, array<string, string>, ?string): array{status: int, cabecalhos: array<string, string>, corpo: string} */
    private $transporte;

    /** @var callable(float): void */
    private $dormir;

    /**
     * @param callable|null $transporte fn(metodo, url, cabecalhos, corpo) => [status, cabecalhos, corpo] (testes)
     * @param callable|null $dormir fn(segundos) (testes)
     */
    public function __construct(
        private readonly string $chave,
        public readonly string $urlBase,
        private readonly float $tempoLimite = 30.0,
        private readonly int $tentativas = 2,
        ?callable $transporte = null,
        ?callable $dormir = null,
    ) {
        $this->transporte = $transporte ?? [$this, 'curl'];
        $this->dormir = $dormir ?? static function (float $s): void {
            usleep((int) ($s * 1_000_000));
        };
    }

    /**
     * @param array{metodo: string, caminho: string, caminhoParams: list<string>, consulta: list<string>, corpo: bool, idempotencia: bool, resposta: string} $spec
     * @param list<string> $caminho
     * @param array<string, mixed> $dados
     * @return array<string, mixed>|string|null
     */
    public function chamar(array $spec, array $caminho, array $dados = [], ?string $idempotencyKey = null): array|string|null
    {
        $url = $spec['caminho'];
        foreach ($spec['caminhoParams'] as $i => $nome) {
            $url = str_replace('{' . $nome . '}', rawurlencode((string) ($caminho[$i] ?? '')), $url);
        }
        $consulta = [];
        foreach ($spec['consulta'] as $c) {
            if (array_key_exists($c, $dados) && $dados[$c] !== null) {
                $consulta[$c] = is_bool($dados[$c]) ? ($dados[$c] ? 'true' : 'false') : (string) $dados[$c];
            }
            unset($dados[$c]);
        }
        if ($consulta) {
            $url .= '?' . http_build_query($consulta, '', '&', PHP_QUERY_RFC3986);
        }
        $corpo = $spec['corpo'] ? json_encode((object) $dados, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR) : null;
        $cab = [
            'Authorization' => 'Bearer ' . $this->chave,
            'User-Agent' => 'notascore-php/' . self::VERSAO,
            'Accept' => $spec['resposta'] === 'json' ? 'application/json' : '*/*',
        ];
        if ($corpo !== null) {
            $cab['Content-Type'] = 'application/json';
        }
        if ($spec['idempotencia']) {
            $k = $idempotencyKey ?? (isset($dados['refExterna']) ? (string) $dados['refExterna'] : null);
            if ($k !== null && $k !== '') {
                $cab['Idempotency-Key'] = $k;
            }
        }
        // Repetir é seguro em leitura, PUT/DELETE e emissão com chave; 429 nunca foi processado.
        $seguro = $spec['metodo'] !== 'POST' || isset($cab['Idempotency-Key']);
        for ($tentativa = 0; ; $tentativa++) {
            try {
                $r = ($this->transporte)($spec['metodo'], $this->urlBase . $url, $cab, $corpo);
            } catch (FalhaDeRede $e) {
                if ($seguro && $tentativa < $this->tentativas) {
                    ($this->dormir)($this->atraso($tentativa));
                    continue;
                }
                throw new NotasCoreErro(0, 'falha_de_rede', 'Não foi possível falar com a Notas Core', $e->getMessage());
            }
            $status = $r['status'];
            $repetivel = $status === 429 || ($seguro && $status >= 500);
            if ($repetivel && $tentativa < $this->tentativas) {
                $ra = (float) ($this->cabecalho($r['cabecalhos'], 'retry-after') ?? 0);
                ($this->dormir)($ra > 0 ? min($ra, 30.0) : $this->atraso($tentativa));
                continue;
            }
            if ($status >= 400) {
                $p = json_decode($r['corpo'], true);
                $p = is_array($p) ? $p : [];
                throw new NotasCoreErro(
                    $status,
                    (string) ($p['codigo'] ?? 'erro_http'),
                    (string) ($p['title'] ?? 'HTTP ' . $status),
                    isset($p['detail']) ? (string) $p['detail'] : null,
                    $p['campos'] ?? null,
                    $p,
                );
            }
            if ($status === 204 || $spec['resposta'] === 'vazio') {
                return null;
            }
            if ($spec['resposta'] !== 'json') {
                return $r['corpo'];
            }
            return json_decode($r['corpo'], true, 512, JSON_THROW_ON_ERROR);
        }
    }

    /**
     * Listagem por cursor: busca a próxima página só quando precisa.
     *
     * @param array{metodo: string, caminho: string, caminhoParams: list<string>, consulta: list<string>, corpo: bool, idempotencia: bool, resposta: string} $spec
     * @param list<string> $caminho
     * @param array<string, mixed> $dados
     * @return \Generator<int, array<string, mixed>>
     */
    public function paginar(array $spec, array $caminho, array $dados = []): \Generator
    {
        $cursor = $dados['cursor'] ?? null;
        do {
            if ($cursor) {
                $dados['cursor'] = $cursor;
            }
            $pagina = $this->chamar($spec, $caminho, $dados);
            foreach ($pagina['itens'] as $item) {
                yield $item;
            }
            $cursor = $pagina['proximoCursor'] ?? null;
        } while ($cursor);
    }

    private function atraso(int $tentativa): float
    {
        return 0.5 * (2 ** $tentativa) * (0.8 + mt_rand() / mt_getrandmax() * 0.4);
    }

    /** @param array<string, string> $cabecalhos */
    private function cabecalho(array $cabecalhos, string $nome): ?string
    {
        foreach ($cabecalhos as $k => $v) {
            if (strtolower($k) === $nome) {
                return $v;
            }
        }
        return null;
    }

    /**
     * @param array<string, string> $cabecalhos
     * @return array{status: int, cabecalhos: array<string, string>, corpo: string}
     */
    private function curl(string $metodo, string $url, array $cabecalhos, ?string $corpo): array
    {
        $h = curl_init($url);
        $recebidos = [];
        $linhas = [];
        foreach ($cabecalhos as $k => $v) {
            $linhas[] = $k . ': ' . $v;
        }
        curl_setopt_array($h, [
            CURLOPT_CUSTOMREQUEST => $metodo,
            CURLOPT_HTTPHEADER => $linhas,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT_MS => (int) ($this->tempoLimite * 1000),
            CURLOPT_HEADERFUNCTION => static function ($c, string $linha) use (&$recebidos): int {
                $partes = explode(':', $linha, 2);
                if (count($partes) === 2) {
                    $recebidos[strtolower(trim($partes[0]))] = trim($partes[1]);
                }
                return strlen($linha);
            },
        ]);
        if ($corpo !== null) {
            curl_setopt($h, CURLOPT_POSTFIELDS, $corpo);
        }
        $saida = curl_exec($h);
        if ($saida === false) {
            $erro = curl_error($h);
            throw new FalhaDeRede($erro);
        }
        $status = (int) curl_getinfo($h, CURLINFO_RESPONSE_CODE);
        return ['status' => $status, 'cabecalhos' => $recebidos, 'corpo' => (string) $saida];
    }
}
