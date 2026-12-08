<?php

namespace Cis\GqlBuilder\Tests\Parts;

use Cis\GqlBuilder\Enums\VariableTypes;
use Cis\GqlBuilder\Parts\Variable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class VariableTest extends TestCase
{
    public static function variableProvider(): array
    {
        return [
            'simple' => [new Variable('name', VariableTypes::String), '$name: String'],
            'required' => [new Variable('name', VariableTypes::String, true), '$name: String!'],
            'dollar prefix is stripped' => [new Variable('$name', VariableTypes::String), '$name: String'],
            'int' => [new Variable('first', VariableTypes::Int), '$first: Int'],
            'boolean' => [new Variable('active', VariableTypes::Boolean), '$active: Boolean'],
            'float' => [new Variable('ratio', VariableTypes::Float), '$ratio: Float'],
            'id' => [new Variable('id', VariableTypes::ID, true), '$id: ID!'],
            'multiple' => [new Variable('names', VariableTypes::String, multiple: true), '$names: [String]'],
            'id array' => [new Variable('ids', VariableTypes::IDArray), '$ids: [ID]'],
            'string array required' => [new Variable('names', VariableTypes::StringArray, true), '$names: [String!]'],
        ];
    }

    #[DataProvider('variableProvider')]
    public function testToString(Variable $variable, string $expected): void
    {
        $this->assertSame($expected, (string)$variable);
    }

    public static function defaultValueProvider(): array
    {
        return [
            'int' => [VariableTypes::Int, 10, '$v: Int = 10'],
            'float' => [VariableTypes::Float, 1.5, '$v: Float = 1.5'],
            'string' => [VariableTypes::String, 'abc', '$v: String = "abc"'],
            'array' => [VariableTypes::IDArray, [1, 2], '$v: [ID] = [1,2]'],
            'string with quote' => [VariableTypes::String, 'a"b', '$v: String = "a\\"b"'],
            'umlaut' => [VariableTypes::String, 'Gerät', '$v: String = "Gerät"'],
            'zero' => [VariableTypes::Int, 0, '$v: Int = 0'],
            'object' => [VariableTypes::String, ['a' => 1, 'b' => 'x'], '$v: String = {a: 1,b: "x"}'],
        ];
    }

    #[DataProvider('defaultValueProvider')]
    public function testDefaultValue(VariableTypes $type, mixed $default, string $expected): void
    {
        $this->assertSame($expected, (string)new Variable('v', $type, defaultValue: $default));
    }

    public function testBooleanDefaultValue(): void
    {
        $false = new Variable('v', VariableTypes::Boolean, defaultValue: false);
        $true = new Variable('v', VariableTypes::Boolean, defaultValue: true);

        $this->assertSame('$v: Boolean = false', (string)$false);
        $this->assertSame('$v: Boolean = true', (string)$true);
    }

    public function testStringDefaultValueIsNotAltered(): void
    {
        $this->assertSame(
            '$v: String = "a  b"',
            (string)new Variable('v', VariableTypes::String, defaultValue: 'a  b')
        );
    }
}
