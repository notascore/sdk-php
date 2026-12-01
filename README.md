# Notas Core para PHP

SDK oficial da [Notas Core](https://notascore.com.br) para PHP: emita NFS-e pelo padrão nacional com poucas linhas.

```bash
composer require notascore/sdk
```

```php
use NotasCore\NotasCore;

$nc = new NotasCore(getenv('NOTASCORE_CHAVE')); // ns_hml_… (homologação) ou ns_prd_…

$doc = $nc->documentos->emitirNfse([
    'empresa' => 'minha-empresa',
    'refExterna' => 'pedido-0001', // também vira a Idempotency-Key
    'competencia' => '2026-11-27',
    'codigoServico' => '040101',
    'descricao' => 'Consulta',
    'valorCentavos' => '25000',
]);

$final = $nc->documentos->aguardar($doc['id']); // AUTORIZADA ou REJEITADA
echo $final['estado'], ' ', $final['numeroNfse'];
```

O que o SDK faz por você:

- escolhe o endereço certo pelo prefixo da chave (homologação ou produção);
- manda a `Idempotency-Key` igual à `refExterna` na emissão;
- repete a chamada em 429 (respeitando o `Retry-After`), 5xx e falha de rede, só quando é seguro;
- lança `NotasCore\NotasCoreErro` com `codigo`, `status`, `titulo` e `campos`;
- percorre a listagem por cursor com `foreach ($nc->documentos->listar([...]) as $doc)`;
- confere a assinatura dos webhooks com `NotasCore::verificarAssinatura($segredo, file_get_contents('php://input'), $_SERVER['HTTP_NOTASCORE_ASSINATURA'] ?? null)`.

Os pedidos e as respostas usam arrays com os nomes da API, e os métodos trazem a forma de cada pedido no PHPDoc.

PHP 8.1 ou mais novo, com as extensões `curl` e `json`, sem outras dependências. Documentação completa: https://notascore.com.br/docs/sdks

Este repositório é gerado a partir da definição pública da API. Encontrou um problema? Escreva para suporte@notascore.com.br.
