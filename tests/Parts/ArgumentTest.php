<?php

namespace Cis\GqlBuilder\Tests\Parts;

use Cis\GqlBuilder\Parts\Argument;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class ArgumentTest extends TestCase
{
    public static function scalarProvider(): array
    {
        return [
            'string' => ['name', 'abc', 'name: "abc"'],
            'int' => ['first', 5, 'first: 5'],
            'zero' => ['offset', 0, 'offset: 0'],
            'float' => ['ratio', 1.5, 'ratio: 1.5'],
            'true' => ['active', true, 'active: true'],
            'false' => ['active', false, 'active: false'],
            'variable' => ['name', '$name', 'name: $name'],
        ];
    }

    #[DataProvider('scalarProvider')]
    public function testScalarValues(string $name, mixed $value, string $expected): void
    {
        $this->assertSame($expected, (string)new Argument($name, $value));
    }

    public function testObjectValue(): void
    {
        $argument = new Argument('filters', [
            'name' => ['i_starts_with' => '$name'],
            'has_primary_ip' => true,
        ], isQueryType: true);

        $this->assertSame(
            'filters: {name: {i_starts_with: $name},has_primary_ip: true}',
            (string)$argument
        );
    }

    public function testObjectValueWithStringAndNumber(): void
    {
        $argument = new Argument('filters', ['status' => 'active', 'limit' => 10], true);

        $this->assertSame('filters: {status: "active",limit: 10}', (string)$argument);
    }

    public function testObjectRequiresArray(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (string)new Argument('filters', 'abc', isQueryType: true);
    }

    public function testListValueIsWrappedInBrackets(): void
    {
        $this->assertSame('ids: ["1", "2"]', (string)new Argument('ids', ['1', '2']));
    }

    public function testApostropheIsNotEscaped(): void
    {
        $this->assertSame('name: "O\'Brien"', (string)new Argument('name', "O'Brien"));
    }

    public function testDoubleQuoteIsEscaped(): void
    {
        $this->assertSame('name: "a\\"b"', (string)new Argument('name', 'a"b'));
    }

    public function testUnicodeInObjectValueIsPreserved(): void
    {
        $this->assertSame(
            'filters: {name: "Gerät"}',
            (string)new Argument('filters', ['name' => 'Gerät'], true)
        );
    }

    public function testDoubleQuoteInObjectValueIsEscaped(): void
    {
        $this->assertSame(
            'filters: {name: "a\\"b"}',
            (string)new Argument('filters', ['name' => 'a"b'], true)
        );
    }

    public function testControlCharactersAreEscaped(): void
    {
        $this->assertSame('text: "a\\nb\\\\c"', (string)new Argument('text', "a\nb\\c"));
    }

    public function testNestedListValues(): void
    {
        $this->assertSame('matrix: [[1, 2], [3]]', (string)new Argument('matrix', [[1, 2], [3]]));
    }

    public function testListInsideObjectValue(): void
    {
        $this->assertSame(
            'filters: {id: {in_list: [1,2]},name: {in_list: ["a","b"]}}',
            (string)new Argument('filters', ['id' => ['in_list' => [1, 2]], 'name' => ['in_list' => ['a', 'b']]], true)
        );
    }

    public function testListAsObjectValue(): void
    {
        $this->assertSame('ids: [1,2]', (string)new Argument('ids', [1, 2], true));
    }

    public function testNullInsideObjectValue(): void
    {
        $this->assertSame('filters: {site: null}', (string)new Argument('filters', ['site' => null], true));
    }

    public function testEnumValue(): void
    {
        $this->assertSame('status: ACTIVE', (string)new Argument('status', 'ACTIVE', valueIsEnum: true));
        $this->assertSame(
            'filters: {status: {exact: ACTIVE}}',
            (string)new Argument('filters', ['status' => ['exact' => 'ACTIVE']], true, true)
        );
    }

    public function testObjectOfArguments(): void
    {
        $argument = new Argument('filters', [
            new Argument('name', 'abc'),
            new Argument('status', 'ACTIVE', valueIsEnum: true),
        ], true);

        $this->assertSame('filters: {name: "abc", status: ACTIVE}', (string)$argument);
    }
}
