# NF-e Import — Gerador de XML de Nota Fiscal de Importação

Sistema PHP para geração de XML de NF-e de entrada de importação a partir de arquivos DI (XML) ou DUIMP (JSON).

## ✅ O que o sistema faz
- Importa dados de DI (XML do Siscomex) ou DUIMP (JSON do NPI)
- Preenche automaticamente o XML da NF-e versão 4.00 (SEFAZ)
- Permite edição manual de todos os campos
- Gera o XML pronto para ser assinado e transmitido pelo emitente
- **Não requer certificado digital** — a assinatura fica com o importador

## 📋 Requisitos
- PHP 7.4 ou superior
- Extensões: `simplexml`, `json`, `session` (todas ativas por padrão)
- Servidor web: Apache, Nginx ou PHP built-in server

## 🚀 Como rodar localmente

```bash
# Dentro da pasta nfe-import
php -S localhost:8080
```

Acesse: http://localhost:8080

## 🗂️ Estrutura dos arquivos

```
nfe-import/
├── index.php           # Passo 1: dados da empresa + upload
├── step2.php           # Passo 2: revisar e editar itens
├── gerar.php           # Geração do XML
├── sucesso.php         # Download do XML gerado
├── partials/
│   └── item_form.php   # Formulário de item (adição)
└── src/
    ├── DiParser.php    # Parser de XML de DI
    ├── DuimpParser.php # Parser de JSON de DUIMP
    └── NfeBuilder.php  # Gerador do XML NF-e 4.00
```

## 📄 Formato do XML DI esperado

O sistema aceita o XML do extrato da DI exportado pelo Siscomex.
Tags suportadas (com fallbacks automáticos):
- `<numeroDI>`, `<dataRegistro>`, `<dataDesembaraco>`
- `<localDesembaraco>`, `<ufDesembaraco>`
- `<viaTransporte>`, `<valorAfrmm>`, `<tpIntermedio>`
- `<importador>` com `<cnpj>`, `<nome>`, endereço
- `<adicoes>/<adicao>` com `<codigoNcm>`, `<descricaoMercadoria>`,
  `<quantidade>`, `<valorTotalReais>`, `<tributos>`

## 📄 Formato do JSON DUIMP esperado

```json
{
  "numeroDUimp": "2024/0001234-5",
  "dataRegistro": "2024-01-15",
  "dataDesembaraco": "2024-01-20",
  "localDesembaraco": "PORTO DE SANTOS",
  "ufDesembaraco": "SP",
  "via": "1",
  "importador": { "cnpj": "12345678000190", "nome": "..." },
  "itens": [{
    "ncm": "85176290",
    "descricao": "APARELHO TELEFONICO",
    "quantidade": 100,
    "unidade": "UN",
    "valorTotal": 25000.00,
    "exportador": { "codigo": "EXP001", "nome": "SUPPLIER" },
    "tributos": {
      "ii":     { "base": 25000.00, "aliquota": 0.00, "valor": 0.00 },
      "ipi":    { "base": 25000.00, "aliquota": 0.00, "valor": 0.00 },
      "pis":    { "base": 25000.00, "aliquota": 2.10, "valor": 525.00 },
      "cofins": { "base": 25000.00, "aliquota": 9.65, "valor": 2412.50 }
    }
  }]
}
```

## 🔧 Deploy em produção (Apache)

Adicione ao `.htaccess` na raiz:
```apache
Options -Indexes
php_flag session.use_strict_mode On
```

## 📝 CFOPs de Importação suportados

| CFOP | Descrição |
|------|-----------|
| 3.101 | Compra para industrialização |
| 3.102 | Compra para comercialização |
| 3.126 | Compra para utilização em serviço |
| 3.127 | Drawback |
| 3.301 | Compra de ativo imobilizado |
| 3.401 | Compra para uso ou consumo |
| 3.551 | Bem para ativo imobilizado |
| 3.556 | Material para uso/consumo |
| 3.930 | Regime aduaneiro especial |

## ⚠️ Observações importantes

1. O XML gerado é **não assinado** — deve ser assinado com o certificado A1/A3 do emitente
2. Após a assinatura, transmitir via software emissor (SEFAZ, ERP, etc.)
3. O campo **Código IBGE do Município** deve ser o código de 7 dígitos (ex: São Paulo = 3550308)
4. Use **ambiente Homologação** para testes antes de emitir em produção
