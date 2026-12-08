<?php

namespace Cis\GqlBuilder\Tests;

use Cis\GqlBuilder\Enums\VariableTypes;
use Cis\GqlBuilder\Parts\Argument;
use Cis\GqlBuilder\Parts\Variable;
use Cis\GqlBuilder\Query;
use PHPUnit\Framework\TestCase;

class PrettyPrintTest extends TestCase
{
    public function testSimpleQuery(): void
    {
        $query = Query::create('device_list', selectionSet: ['id', 'name'])
            ->setOutputFlags(Query::QUERY_PRETTY_PRINT);

        $this->assertSame(
            implode("\n", [
                'query {',
                '    device_list {',
                '        id',
                '        name',
                '    }',
                '}',
            ]),
            (string)$query
        );
    }

    public function testQueryWithArgumentsAndVariables(): void
    {
        $query = (new Query())->setSelectionSet([
            (new Query('device_list'))
                ->setSelectionSet([
                    'id',
                    'name',
                    (new Query('interfaces'))->setSelectionSet(['id', 'name']),
                ])
                ->setArguments([
                    new Argument('filters', [
                        'name' => ['i_starts_with' => '$name'],
                        'has_primary_ip' => true,
                    ], isQueryType: true),
                ]),
        ])->setVariables([
            new Variable('name', VariableTypes::String, true),
        ])->setOutputFlags(Query::QUERY_PRETTY_PRINT);

        $this->assertSame(
            implode("\n", [
                'query ($name: String!) {',
                '    device_list (filters: {name: {i_starts_with: $name},has_primary_ip: true}) {',
                '        id',
                '        name',
                '        interfaces {',
                '            id',
                '            name',
                '        }',
                '    }',
                '}',
            ]),
            (string)$query
        );
    }

    public function testCustomLineIndent(): void
    {
        $query = Query::create('device_list', selectionSet: ['id'])
            ->setOutputFlags(Query::QUERY_PRETTY_PRINT)
            ->setLineIndent(2);

        $this->assertSame("query {\n  device_list {\n    id\n  }\n}", (string)$query);
    }

    public function testOddLineIndentIsIgnored(): void
    {
        $query = Query::create('device_list', selectionSet: ['id'])
            ->setOutputFlags(Query::QUERY_PRETTY_PRINT)
            ->setLineIndent(3);

        $this->assertSame("query {\n    device_list {\n        id\n    }\n}", (string)$query);
    }

    public function testStringLiteralsAreNotAltered(): void
    {
        $query = Query::create(
            'device_list',
            selectionSet: ['id'],
            arguments: [['name', 'a {b} (c)']],
        )->setOutputFlags(Query::QUERY_PRETTY_PRINT);

        $this->assertStringContainsString('"a {b} (c)"', (string)$query);
    }

    public function testEscapedQuotesInLiteralsAndVariableDefaults(): void
    {
        $query = Query::create(
            selectionSet: [
                Query::query('device_list', ['id'], arguments: [
                    new Argument('filters', ['name' => ['exact' => 'say "hi" {x}']], true),
                ]),
            ],
            variables: [['status', VariableTypes::String, false, false, 'a  (b)']],
        )->setOutputFlags(Query::QUERY_PRETTY_PRINT);

        $this->assertSame(
            implode("\n", [
                'query ($status: String = "a  (b)") {',
                '    device_list (filters: {name: {exact: "say \"hi\" {x}"}}) {',
                '        id',
                '    }',
                '}',
            ]),
            (string)$query
        );
    }
}
