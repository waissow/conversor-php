<?php
/**
 * Conversor em PHP — temperatura, distância e moeda (exemplo).
 *
 * Funciona de dois jeitos com o mesmo arquivo:
 *   CLI:  php conversor.php temperatura 100 c f
 *         php conversor.php distancia 42 km mi
 *         php conversor.php moeda 100 brl usd
 *   Web:  php -S localhost:8000  ->  http://localhost:8000/conversor.php
 *
 * A parte de moeda usa taxas FIXAS DE EXEMPLO, só pra demonstrar a conta.
 * Não é cotação real — pra valer, teria que buscar numa API de câmbio.
 */
declare(strict_types=1);

// ---------------------------------------------------------------------------
// Conversões (funções puras, fáceis de testar)
// ---------------------------------------------------------------------------

/** Temperatura entre c (Celsius), f (Fahrenheit) e k (Kelvin). */
function converterTemperatura(float $valor, string $de, string $para): float
{
    // Passa tudo por Celsius, que é a base que eu decoro sem pensar.
    $celsius = match (strtolower($de)) {
        'c' => $valor,
        'f' => ($valor - 32) * 5 / 9,
        'k' => $valor - 273.15,
        default => throw new InvalidArgumentException("Unidade de temperatura desconhecida: $de (use c, f ou k)"),
    };
    return match (strtolower($para)) {
        'c' => $celsius,
        'f' => $celsius * 9 / 5 + 32,
        'k' => $celsius + 273.15,
        default => throw new InvalidArgumentException("Unidade de temperatura desconhecida: $para (use c, f ou k)"),
    };
}

/** Distância entre m, km, mi (milha), ft (pé) e in (polegada). */
function converterDistancia(float $valor, string $de, string $para): float
{
    // Fator de cada unidade em metros.
    $emMetros = [
        'm'  => 1.0,
        'km' => 1000.0,
        'mi' => 1609.344,
        'ft' => 0.3048,
        'in' => 0.0254,
    ];
    $de = strtolower($de);
    $para = strtolower($para);
    if (!isset($emMetros[$de], $emMetros[$para])) {
        throw new InvalidArgumentException('Unidade de distância desconhecida (use m, km, mi, ft ou in)');
    }
    return $valor * $emMetros[$de] / $emMetros[$para];
}

/**
 * Moeda com taxas fixas de EXEMPLO (valores inventados pra demonstração,
 * não use pra decidir nada com dinheiro de verdade).
 * Base: 1 USD = 5.00 BRL = 0.92 EUR.
 */
function converterMoeda(float $valor, string $de, string $para): float
{
    $porDolar = [
        'usd' => 1.0,
        'brl' => 5.00,
        'eur' => 0.92,
    ];
    $de = strtolower($de);
    $para = strtolower($para);
    if (!isset($porDolar[$de], $porDolar[$para])) {
        throw new InvalidArgumentException('Moeda desconhecida (use brl, usd ou eur)');
    }
    return $valor / $porDolar[$de] * $porDolar[$para];
}

/** Despacha pelo tipo: temperatura | distancia | moeda. */
function converter(string $tipo, float $valor, string $de, string $para): float
{
    return match (strtolower($tipo)) {
        'temperatura' => converterTemperatura($valor, $de, $para),
        'distancia'   => converterDistancia($valor, $de, $para),
        'moeda'       => converterMoeda($valor, $de, $para),
        default => throw new InvalidArgumentException("Tipo desconhecido: $tipo (use temperatura, distancia ou moeda)"),
    };
}

function formatar(float $valor): string
{
    // 2 casas pra moeda faz sentido; pra resto, tiro zero à toa.
    $texto = number_format($valor, 4, ',', '.');
    return rtrim(rtrim($texto, '0'), ',');
}

// ---------------------------------------------------------------------------
// CLI
// ---------------------------------------------------------------------------

if (PHP_SAPI === 'cli' && realpath($_SERVER['argv'][0] ?? '') === __FILE__) {
    $args = array_slice($_SERVER['argv'], 1);
    if (count($args) !== 4 || !is_numeric(str_replace(',', '.', $args[1]))) {
        fwrite(STDERR, "Uso: php conversor.php <temperatura|distancia|moeda> <valor> <de> <para>\n");
        fwrite(STDERR, "Ex.: php conversor.php temperatura 100 c f\n");
        exit(1);
    }
    [$tipo, $valor, $de, $para] = $args;
    try {
        $resultado = converter($tipo, (float) str_replace(',', '.', $valor), $de, $para);
        echo formatar((float) str_replace(',', '.', $valor)), " $de = ", formatar($resultado), " $para\n";
        if (strtolower($tipo) === 'moeda') {
            echo "(taxa fixa de exemplo, não é cotação real)\n";
        }
    } catch (InvalidArgumentException $e) {
        fwrite(STDERR, 'Erro: ' . $e->getMessage() . "\n");
        exit(1);
    }
    exit(0);
}

// ---------------------------------------------------------------------------
// Web (formulário simples, sem framework)
// ---------------------------------------------------------------------------

if (PHP_SAPI !== 'cli') {
    $resultado = null;
    $erro = null;
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        // Nada de confiar no que vem do formulário: valida tudo aqui.
        $tipo = (string) ($_POST['tipo'] ?? '');
        $valorBruto = str_replace(',', '.', (string) ($_POST['valor'] ?? ''));
        $de = (string) ($_POST['de'] ?? '');
        $para = (string) ($_POST['para'] ?? '');
        if (!is_numeric($valorBruto)) {
            $erro = 'Digite um valor numérico.';
        } else {
            try {
                $resultado = converter($tipo, (float) $valorBruto, $de, $para);
            } catch (InvalidArgumentException $e) {
                $erro = $e->getMessage();
            }
        }
    }
    $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES, 'UTF-8');
    ?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Conversor — Walysson Lima</title>
  <style>
    body { font-family: system-ui, sans-serif; background: #f4f5f7; color: #17181c;
           display: flex; justify-content: center; padding: 40px 16px; }
    main { background: #fff; border: 1px solid #e4e6eb; border-radius: 20px;
           padding: 28px; width: min(440px, 100%); box-shadow: 0 18px 45px rgba(0,0,0,.08); }
    h1 { font-size: 22px; margin: 0 0 6px; }
    p.sub { color: #6b6f7a; margin: 0 0 20px; font-size: 14px; }
    label { display: block; font-size: 13px; color: #6b6f7a; margin: 14px 0 6px; }
    input, select { width: 100%; padding: 12px; border: 1px solid #e4e6eb;
                    border-radius: 12px; font-size: 16px; box-sizing: border-box; }
    .linha { display: grid; grid-template-columns: 1fr 1fr; gap: 12px; }
    button { width: 100%; margin-top: 20px; padding: 14px; border: 0; border-radius: 12px;
             background: #6c4cf1; color: #fff; font-size: 16px; font-weight: 600; cursor: pointer; }
    .resultado { margin-top: 20px; font-size: 24px; font-weight: 650; text-align: center; }
    .erro { margin-top: 20px; color: #d64545; text-align: center; }
    .nota { color: #6b6f7a; font-size: 12px; text-align: center; margin-top: 8px; }
  </style>
</head>
<body>
<main>
  <h1>Conversor</h1>
  <p class="sub">Temperatura, distância e moeda — PHP puro, sem framework.</p>
  <form method="post">
    <label for="tipo">Tipo</label>
    <select id="tipo" name="tipo">
      <option value="temperatura">Temperatura (c, f, k)</option>
      <option value="distancia">Distância (m, km, mi, ft, in)</option>
      <option value="moeda">Moeda (brl, usd, eur) — taxa de exemplo</option>
    </select>
    <label for="valor">Valor</label>
    <input id="valor" name="valor" inputmode="decimal" placeholder="Ex.: 100" required>
    <div class="linha">
      <div>
        <label for="de">De</label>
        <input id="de" name="de" placeholder="c" required>
      </div>
      <div>
        <label for="para">Para</label>
        <input id="para" name="para" placeholder="f" required>
      </div>
    </div>
    <button type="submit">Converter</button>
  </form>
  <?php if ($resultado !== null): ?>
    <div class="resultado"><?= $e(formatar($resultado)) ?> <?= $e(strtolower((string) $_POST['para'])) ?></div>
    <?php if (strtolower((string) $_POST['tipo']) === 'moeda'): ?>
      <p class="nota">Taxa fixa de exemplo — não é cotação real.</p>
    <?php endif; ?>
  <?php elseif ($erro !== null): ?>
    <div class="erro"><?= $e($erro) ?></div>
  <?php endif; ?>
</main>
</body>
</html>
    <?php
}
