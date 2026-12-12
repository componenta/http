<?php

declare(strict_types=1);

namespace Componenta\Http;

final class Vary
{
    private function __construct() {}

    /**
     * Merge names case-insensitively, preserving their first spelling.
     * A wildcard anywhere in the input replaces the entire list.
     *
     * @param array<string> $lines Existing Vary header lines.
     * @return list<string> Field names in order of first appearance.
     */
    public static function merge(array $lines, string ...$fields): array
    {
        $names = [];

        foreach ([...array_values($lines), ...$fields] as $line) {
            foreach (explode(',', $line) as $part) {
                $name = trim($part);
                if ($name === '*') {
                    return ['*'];
                }
                if ($name !== '') {
                    $names[strtolower($name)] ??= $name;
                }
            }
        }

        return array_values($names);
    }
}
