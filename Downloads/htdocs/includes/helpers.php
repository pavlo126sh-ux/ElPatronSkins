<?php
function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function rarityClass(string $rarity): string
{
    return match ($rarity) {
        'Consumer Grade' => 'rarity-consumer',
        'Industrial Grade' => 'rarity-industrial',
        'Mil-Spec' => 'rarity-milspec',
        'Restricted' => 'rarity-restricted',
        'Classified' => 'rarity-classified',
        'Covert' => 'rarity-covert',
        'Special' => 'rarity-special',
        default => 'rarity-default',
    };
}