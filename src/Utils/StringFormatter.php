<?php

namespace Cis\GqlBuilder\Utils;

use JsonException;

class StringFormatter
{
    public static function cleanSpaces(string $input): string
    {
        return preg_replace('/ {2,}/', ' ', $input);
    }

    /**
     * Returns the given value as quoted GraphQL string literal.
     *
     * The escape sequences produced by json_encode (\" \\ \n \t \uXXXX ...) are a
     * subset of the escape sequences allowed in GraphQL string literals.
     *
     * @throws JsonException
     */
    public static function quote(string $input): string
    {
        return json_encode($input, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    }
}
