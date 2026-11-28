# #<n> <título da issue>

Issue: https://github.com/ctambosi/teddy-bier-tools/issues/<n> · Trilha: feature · Status: rascunho | aprovada

## Spec

### Objetivo
Uma ou duas frases: o que o cervejeiro consegue fazer depois disto.

### Entradas
| Campo (payload) | Rótulo na tela | Unidade | Tipo | Obrigatório | Limites | Input (SgInput / useDecimalInput casas N / inteiro) |
|---|---|---|---|---|---|---|

### Cálculo
- Fórmula, com cada símbolo ligado a uma entrada.
- Constantes com nome e valor.
- Fonte: URL ou livro + seção.
- Arredondamento de cada saída e o porquê (SG nunca).

### Valores de referência
| Caso | Entradas | Saída esperada | Origem (fonte) |
|---|---|---|---|

Pelo menos 2 da fonte, mais os limites.

### Saída (JSON do POST)
```json
{ "campo": 0.0 }
```

### Erros
| Condição | Chave | Mensagem PT-BR |
|---|---|---|

### Tela
Rota/chave, categoria no `ToolsMetadata`, `label`, `description`, como o resultado aparece, comportamento do `limpar()`.

### Fora do escopo
O que não será feito.

## Plan

- [ ] 1. `<arquivo>`: o que muda. Teste: `<teste que prova>`
