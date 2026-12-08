<?php

namespace Cis\GqlBuilder\Utils;

/**
 * Formats a compact GraphQL query string into a human-readable, indented representation.
 */
class QueryPrettifier
{
    public function __construct(
        protected int $lineIndent = 4,
    ) {
    }

    public function prettify(string $query): string
    {
        // Mask string literals, so the formatting below cannot alter their content.
        $literals = [];
        $query = preg_replace_callback(
            '/"(?:[^"\\\\]|\\\\.)*"/s',
            function (array $match) use (&$literals): string {
                $literals[] = $match[0];
                return "\x01" . (count($literals) - 1) . "\x01";
            },
            $query
        );

        $newQuery = $this->splitQueryOnBrackets($query);
        $newQuery = $this->insertLineIndent($newQuery);
        $newQuery = $this->reformatQueryStringFields($newQuery);

        $newQuery = str_replace(
            ["\t", ":  {"],
            [str_repeat(" ", $this->lineIndent), ": {"],
            implode("\n", $newQuery)
        );

        $newQuery = preg_replace('/([^(]+)\(/', '$1 (', $newQuery);

        return preg_replace_callback(
            '/\x01(\d+)\x01/',
            fn (array $match): string => $literals[(int)$match[1]],
            $newQuery
        );
    }

    /**
     * @return string[]
     */
    private function splitQueryOnBrackets(string $query): array
    {
        $newQuery = explode("\n", str_replace(["{", "}"], [" {\n", "\n}\n"], $query));
        for ($i = 1; $i < count($newQuery); $i++) {
            if (str_contains($newQuery[$i], "{")) {
                if (str_contains($newQuery[$i - 1], "(") && !str_contains($newQuery[$i - 1], ")")) {
                    $newQuery[$i] = trim($newQuery[$i - 1], "\t") . $newQuery[$i];
                    unset($newQuery[$i - 1]);
                }
            } elseif (
                str_contains($newQuery[$i - 1], '{')
                && str_contains($newQuery[$i - 1], '(')
                && !str_contains($newQuery[$i - 1], ')')
            ) {
                $newQuery[$i] = $newQuery[$i - 1] . $newQuery[$i];
                unset($newQuery[$i - 1]);
            }
        }
        return array_filter($newQuery, fn($q) => trim($q) !== '');
    }

    /**
     * @param string[] $newQuery
     * @return string[]
     */
    private function insertLineIndent(array $newQuery): array
    {
        $level = 0;
        foreach ($newQuery as $i => $value) {
            if (str_ends_with($value, '{')) {
                $newQuery[$i] = str_repeat("\t", $level) . $value;
                $level++;
            } elseif (str_ends_with($value, '}')) {
                $level = max(0, $level - 1);
                $newQuery[$i] = str_repeat("\t", $level) . $value;
            } else {
                $newQuery[$i] = str_repeat("\t", $level) . $value;
            }
        }
        return $newQuery;
    }

    /**
     * Splits lines with multiple scalar fields into one line per field.
     *
     * @param string[] $query
     * @return string[]
     */
    private function reformatQueryStringFields(array $query): array
    {
        $reformattedQuery = [];

        foreach ($query as $value) {
            if (preg_match('/^(\t+)([\w-] ?)+$/', $value, $matches)) {
                $parts = array_map(fn($p) => $matches[1] . $p, explode(' ', ltrim($matches[0], "\t")));
                array_push($reformattedQuery, ...$parts);
            } elseif (preg_match('/^(\t+)([\w-] ?)+({)?$/', $value, $matches)) {
                $parts = array_map(fn($p) => $matches[1] . $p, explode(' ', trim($matches[0], "\t {")));
                if (array_key_exists(3, $matches)) {
                    $lastPart = array_pop($parts);
                    array_push($reformattedQuery, ...$parts);
                    $reformattedQuery[] = $lastPart . ' {';
                } else {
                    array_push($reformattedQuery, ...$parts);
                }
            } else {
                $reformattedQuery[] = $value;
            }
        }
        return $reformattedQuery;
    }
}
