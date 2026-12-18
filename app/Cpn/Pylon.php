<?php

namespace App\Cpn;

class Pylon
{
    public const TYPES = ['cents_per_liter', 'percent'];

    /**
     * @param  array<int, string>  $fuels  slugi paliw promocji
     * @param  array<string, mixed>  $limits  dzisiejszy wiersz max (pb95, pb98, on jako float|null)
     * @return array{rows: array<int, array<string, mixed>>, uncovered: array<int, string>}
     */
    public static function calculate(array $fuels, ?string $type, mixed $value, array $limits): array
    {
        $empty = ['rows' => [], 'uncovered' => []];

        if (! in_array($type, self::TYPES, true) || ! is_numeric($value) || (float) $value <= 0) {
            return $empty;
        }

        $value = (float) $value;
        $rows = [];
        $uncovered = [];

        foreach (array_values(array_unique($fuels)) as $slug) {
            $max = self::limit($limits, $slug);

            if ($max === null) {
                $uncovered[] = $slug;

                continue;
            }

            $price = $type === 'cents_per_liter'
                ? round($max - $value / 100, 2)
                : round($max * (1 - $value / 100), 2);

            if ($price <= 0) {
                continue;
            }

            $rows[] = ['fuel' => $slug, 'max' => $max, 'price' => $price];
        }

        return ['rows' => $rows, 'uncovered' => $uncovered];
    }

    private static function limit(array $limits, string $slug): ?float
    {
        if (! in_array($slug, ['pb95', 'pb98', 'on'], true) || ! is_numeric($limits[$slug] ?? null)) {
            return null;
        }

        return (float) $limits[$slug];
    }
}
