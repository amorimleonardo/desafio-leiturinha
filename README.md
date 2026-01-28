# Desafio Técnico Backend

Este projeto implementa um processo de importação de produtos a partir de arquivos CSV, com foco em **robustez, escalabilidade e segurança**.

O fluxo foi pensado para funcionar de forma assíncrona, tolerante a falhas e segura em cenários de concorrência.

## Arquitetura da Solução

O processo de importação segue os seguintes passos:

1. Os arquivos CSV são disponibilizados no diretório privado:

```
storage/app/private/imports/products
```

2. Um comando Artisan (`products:import`) é responsável por:
   * Identificar arquivos disponíveis para importação
   * Garantir que apenas um processo trabalhe em cada arquivo
   * Processar os registros linha a linha
   * Persistir os dados de forma idempotente

3. O status de cada arquivo é controlado via tabela `import_files`, permitindo rastreabilidade e reprocessamento seguro.

## Concorrência

O sistema foi projetado para funcionar corretamente mesmo com múltiplos processos rodando simultaneamente, utilizando a seguinte estratégia:

* Cada arquivo CSV é registrado na tabela `import_files`
* Antes do processamento, o arquivo é bloqueado logicamente via banco de dados
* Caso outro processo tente importar o mesmo arquivo, ele não consegue obter o lock e o ignora

## Duplicidade

A duplicidade é tratada em dois níveis:

### 1. Duplicidade de arquivos

* Cada arquivo possui um registro único em `import_files`
* Arquivos já processados ou em processamento não são reimportados

### 2. Duplicidade de produtos

* O campo `external_id` é utilizado como chave única do produto
* A persistência utiliza `updateOrCreate`, garantindo que:
   * Produtos existentes sejam atualizados
   * Novos produtos sejam criados
   * Reprocessamentos não gerem registros duplicados

Essa abordagem garante idempotência, permitindo reexecução segura do processo.

## Falhas

O sistema foi pensado para ser tolerante a falhas, evitando que erros pontuais comprometam o processamento completo, utilizando as seguintes estratégias:

* Falhas em uma linha do CSV não interrompem o processamento do arquivo
* Cada linha é validada individualmente
* Erros são registrados em log para posterior análise
* Caso um erro crítico ocorra no arquivo, ele é marcado como `failed` na tabela `import_files`

## Processamento em Lote

O processamento dos arquivos é feito em lote, seguindo boas práticas para grandes volumes de dados:

* Leitura do CSV via stream (sem carregar o arquivo inteiro em memória)
* Processamento linha a linha
* Baixo consumo de memória
* Adequado para arquivos grandes

Essa abordagem permite escalar o volume de dados sem impacto significativo de performance.

## Escalabilidade e Evolução

A solução foi desenhada para fácil evolução, permitindo:

* Execução via Queues (ex: AWS SQS)
* Processamento distribuído com múltiplos workers
* Execução automática via scheduler
* Monitoramento e retry de falhas

## Como executar

### 1. Posicionar o arquivo CSV

```
storage/app/private/imports/products/products_01.csv
```

### 2. Executar o comando

```bash
php artisan products:import
```

### 3. Verificar resultados

```sql
SELECT * FROM import_files;
SELECT * FROM products;
```