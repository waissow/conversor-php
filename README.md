# Conversor em PHP

![Conversor em PHP — terminal e web](imagens/capa.jpg)

Conversor de temperatura, distância e moeda em PHP puro, num arquivo só que funciona de dois jeitos: no terminal e no navegador. PHP é a linguagem do meu sistema principal, o [Ágile](https://github.com/waissow/agile), então esse projeto é meu jeito de deixar registrado o básico bem feito nela.

## Como usar

No terminal:

```bash
php conversor.php temperatura 100 c f   # 100 c = 212 f
php conversor.php distancia 42 km mi    # 42 km = 26,0976 mi
php conversor.php moeda 100 brl usd     # 100 brl = 20 usd
```

No navegador, com o servidor embutido do próprio PHP:

```bash
php -S localhost:8000
# abre http://localhost:8000/conversor.php
```

## O que converte

- **Temperatura:** Celsius, Fahrenheit e Kelvin (`c`, `f`, `k`)
- **Distância:** metro, quilômetro, milha, pé e polegada (`m`, `km`, `mi`, `ft`, `in`)
- **Moeda:** real, dólar e euro (`brl`, `usd`, `eur`)

Um aviso honesto sobre a moeda: as taxas são **fixas e inventadas**, só pra demonstrar a conta (1 USD = 5,00 BRL = 0,92 EUR). Não é cotação real e não serve pra decidir nada com dinheiro. Pra valer, teria que buscar numa API de câmbio — fica de próximo passo.

## Como funciona

As conversões são funções puras, separadas da entrada/saída: temperatura passa tudo por Celsius, distância passa tudo por metro, moeda passa tudo por dólar. Aí o terminal e o formulário web usam as mesmas funções, sem duplicar regra.

O formulário valida tudo no servidor antes de converter e escapa a saída com `htmlspecialchars`. Formulário é porta de entrada, então trato como tal mesmo num projetinho.

Sem dependência, sem Composer. PHP 8.0+ (uso `match` e tipos).

## Testes

```bash
php testes.php
```

## Licença

MIT — pode usar, estudar e adaptar.

---

[Walysson Lima](https://github.com/waissow) · Fortaleza/CE · Engenharia de IA & Química
