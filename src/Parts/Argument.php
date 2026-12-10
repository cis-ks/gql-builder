<?php

namespace Cis\GqlBuilder\Parts;

use Cis\GqlBuilder\Utils\StringFormatter;
use InvalidArgumentException;
use JsonException;

class Argument
{
    public function __construct(
        protected string $name,
        protected string|int|float|bool|array $value,
        protected bool $isQueryType = false,
        protected bool $valueIsEnum = false,
    ) {
        if ($this->isQueryType && !is_array($value)) {
            throw new InvalidArgumentException('Argument as Object requires value to be an array');
        }
    }

    public function __toString(): string
    {
        return sprintf(
            '%s: %s',
            $this->name,
            $this->generateValue($this->value)
        );
    }

    protected function generateValue(mixed $value): string
    {
        return match (true) {
            is_null($value) => $this->generateNullValue(),
            is_string($value) => $this->generateStringValue($value),
            is_int($value) || is_float($value) => $this->generateIntFloatValue($value),
            is_bool($value) => $this->generateBoolValue($value),
            is_array($value) && $this->isQueryType => $this->generateObjectValue($value),
            is_array($value) => $this->generateArrayValue($value),
            $value instanceof Argument => (string)$value,
            default => throw new InvalidArgumentException('Unsupported value type')
        };
    }

    protected function generateNullValue(): string
    {
        return 'null';
    }

    /**
     * @throws JsonException
     */
    protected function generateStringValue(mixed $value): string
    {
        if (str_starts_with($value, '$') || $this->valueIsEnum) {
            return $value;
        } else {
            return StringFormatter::quote($value);
        }
    }

    protected function generateIntFloatValue(mixed $value): string
    {
        return (string)$value;
    }

    protected function generateBoolValue(mixed $value): string
    {
        return $value ? 'true' : 'false';
    }

    protected function generateObjectValue(mixed $value): string
    {
        if (is_array($value) && $this->hasOnlyArgumentsInList($value)) {
            return sprintf("{%s}", implode(', ', array_map(fn ($v) => (string)$v, $value)));
        }

        return $this->generateObjectPart($value);
    }

    protected function generateObjectPart(mixed $value): string
    {
        if (!is_array($value)) {
            return $this->generateValue($value);
        }

        if (StringFormatter::isListLike($value)) {
            return sprintf('[%s]', implode(',', array_map(fn ($v) => $this->generateObjectPart($v), array_values($value))));
        }

        $fields = [];
        foreach ($value as $key => $fieldValue) {
            $fields[] = sprintf('%s: %s', $key, $this->generateObjectPart($fieldValue));
        }

        return sprintf('{%s}', implode(',', $fields));
    }

    protected function generateArrayValue(mixed $value): string
    {
        return sprintf('[%s]', implode(', ', array_map(fn ($v) => $this->generateValue($v), array_values($value))));
    }

    protected function hasOnlyArgumentsInList(array $value): bool
    {
        return count(array_filter($value, fn($v) => $v instanceof Argument)) == count($value);
    }
}
