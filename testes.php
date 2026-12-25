<?php
/** Testes rápidos — rode com: php testes.php */
declare(strict_types=1);

require __DIR__ . '/conversor.php';

$falhas = 0;
function perto(float $a, float $b): bool
{
    return abs($a - $b) < 1e-9;
}
function confere(string $nome, bool $ok): void
{
    global $falhas;
    echo ($ok ? 'ok   ' : 'FALHA'), " $nome\n";
    if (!$ok) {
        $falhas++;
    }
}

confere('100°C = 212°F', perto(converterTemperatura(100, 'c', 'f'), 212));
confere('32°F = 0°C', perto(converterTemperatura(32, 'f', 'c'), 0));
confere('0°C = 273.15K', perto(converterTemperatura(0, 'c', 'k'), 273.15));
confere('1 km = 1000 m', perto(converterDistancia(1, 'km', 'm'), 1000));
confere('1 mi ≈ 1.609 km', abs(converterDistancia(1, 'mi', 'km') - 1.609344) < 1e-9);
confere('100 BRL = 20 USD (exemplo)', perto(converterMoeda(100, 'brl', 'usd'), 20));
confere('despacho por tipo', perto(converter('distancia', 2, 'km', 'm'), 2000));

try {
    converterTemperatura(1, 'x', 'c');
    confere('unidade inválida lança erro', false);
} catch (InvalidArgumentException) {
    confere('unidade inválida lança erro', true);
}

exit($falhas === 0 ? 0 : 1);
