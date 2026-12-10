<?php

namespace Cis\GqlBuilder\Parts;

use Cis\GqlBuilder\Enums\VariableTypes;
use Cis\GqlBuilder\Utils\StringFormatter;
use InvalidArgumentException;

class Variable
{
    public function __construct(
        protected string $name,
        protected VariableTypes $type,
        protected bool $required = false,
        protected bool $multiple = false,
        protected mixed $defaultValue = null,
    ) {
        if (str_starts_with($this->type->value, '[') && str_ends_with($this->type->value, ']')) {
            $this->multiple = true;
            $this->type = VariableTypes::{str_replace('Array', '', $this->type->name)};
        }
    }

    public function __toString(): string
    {
        return sprintf(
            '$%s: %s%s%s%s%s',
            ltrim($this->name, '$'),
            $this->multiple ? '[' : '',
            $this->type->value,
            $this->required ? '!' : '',
            $this->multiple ? ']' : '',
            $this->defaultValue === null ? '' : ' = ' . $this->defaultValueToString($this->defaultValue),
        );
    }

    protected function defaultValueToString(mixed $value): string
    {
        return match (true) {
            is_null($value) => 'null',
            is_bool($value) => $value ? 'true' : 'false',
            is_int($value), is_float($value) => (string)$value,
            is_string($value) => StringFormatter::quote($value),
            is_array($value) && StringFormatter::isListLike($value) => sprintf(
                '[%s]',
                implode(',', array_map(fn ($v) => $this->defaultValueToString($v), array_values($value)))
            ),
            is_array($value) => sprintf(
                '{%s}',
                implode(',', array_map(
                    fn ($k, $v) => sprintf('%s: %s', $k, $this->defaultValueToString($v)),
                    array_keys($value),
                    $value
                ))
            ),
            default => throw new InvalidArgumentException('Unsupported default value type: ' . get_debug_type($value)),
        };
    }
}
