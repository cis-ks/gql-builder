<?php

namespace Cis\GqlBuilder\Tests;

use Cis\GqlBuilder\Enums\VariableTypes;
use Cis\GqlBuilder\Exceptions\EmptySelectionSetException;
use Cis\GqlBuilder\Parts\Argument;
use Cis\GqlBuilder\Parts\FiltersArgument;
use Cis\GqlBuilder\Parts\Variable;
use Cis\GqlBuilder\Query;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class QueryTest extends TestCase
{
    public function testSimpleQueryVariantsAreEqual(): void
    {
        $expected = 'query{device_list{id name}}';

        $query = new Query('device_list');
        $query->setSelectionSet(['id', 'name']);

        $this->assertSame($expected, (string)$query);
        $this->assertSame($expected, (string)(new Query('device_list'))->setSelectionSet(['id', 'name']));
        $this->assertSame($expected, (string)Query::create(name: 'device_list', selectionSet: ['id', 'name']));
    }

    public function testRootQueryWithSubQueries(): void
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
        ]);

        $this->assertSame(
            'query($name: String!){device_list(filters: {name: {i_starts_with: $name},has_primary_ip: true})'
            . '{id name interfaces{id name}}}',
            (string)$query
        );
    }

    public function testStaticCreateWithArrayDefinitions(): void
    {
        $query = Query::create(
            selectionSet: [
                Query::query(
                    name: 'device_list',
                    selectionSet: ['id'],
                    arguments: [['filters', ['name' => ['exact' => '$name']], true]],
                ),
            ],
            variables: [['name', VariableTypes::String, true]],
        );

        $this->assertSame(
            'query($name: String!){device_list(filters: {name: {exact: $name}}){id}}',
            (string)$query
        );
    }

    public function testQueryName(): void
    {
        $query = Query::create(selectionSet: [Query::query('device_list', ['id'])])
            ->setQueryName('GetDevices');

        $this->assertSame('query GetDevices{device_list{id}}', (string)$query);
    }

    public function testAlias(): void
    {
        $query = Query::create(selectionSet: [
            Query::query('device_list', ['id'], alias: 'devices'),
            (new Query('device_list'))->setAlias('others')->setSelectionSet(['name']),
        ]);

        $this->assertSame('query{devices: device_list{id} others: device_list{name}}', (string)$query);
    }

    public function testMultipleArguments(): void
    {
        $query = Query::query('device_list', ['id'], arguments: [
            new FiltersArgument(['status' => 'active']),
            ['first', 10],
        ]);

        $this->assertSame('device_list(filters: {status: "active"}, first: 10){id}', (string)$query);
    }

    public function testVariablesAreIgnoredOnNestedQueries(): void
    {
        $query = Query::query('device_list', ['id'])
            ->setVariables([new Variable('name', VariableTypes::String)]);

        $this->assertSame('device_list{id}', (string)$query);
    }

    public function testSetVariablesRejectsNonVariables(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (new Query())->setVariables(['name']);
    }

    public function testEmptySelectionSetThrows(): void
    {
        $this->expectException(EmptySelectionSetException::class);

        (string)(new Query('device_list'))->setSelectionSet([]);
    }

    public function testHasEmptySelectionSet(): void
    {
        $this->assertTrue((new Query('a'))->hasEmptySelectionSet());
        $this->assertTrue((new Query('a'))->setSelectionSet([])->hasEmptySelectionSet());
        $this->assertFalse((new Query('a'))->setSelectionSet(['id'])->hasEmptySelectionSet());
    }

    public function testTypeQueriesAreRenderedInOrder(): void
    {
        $query = Query::create(selectionSet: [
            Query::query('__type', ['name'], arguments: [['name', 'DeviceType']]),
            Query::query('device_list', ['id']),
        ]);

        $this->assertSame('query{__type(name: "DeviceType"){name} device_list{id}}', (string)$query);
        $this->assertCount(1, $query->getTypeQueries());
        $this->assertTrue($query->getTypeQueries()[0]->isTypeQuery());
    }

    public function testTypeQueriesCanBeFilteredOut(): void
    {
        $query = Query::create(selectionSet: [
            Query::query('device_list', ['id']),
            Query::query('__type', ['name'], arguments: [['name', 'DeviceType']]),
        ])->setOutputFlags(Query::QUERY_FILTER_OUT_TYPE_QUERIES);

        $this->assertSame('query{device_list{id}}', (string)$query);
        $this->assertCount(1, $query->getTypeQueries());
    }

    public function testGetTypeQueriesWithoutSelectionSet(): void
    {
        $this->assertSame([], (new Query())->getTypeQueries());
    }

    public function testQueryWithOnlyTypeQuery(): void
    {
        $query = Query::create(selectionSet: [
            Query::query('__type', ['name'], arguments: [['name', 'DeviceType']]),
        ]);

        $this->assertSame('query{__type(name: "DeviceType"){name}}', (string)$query);
    }

    public function testQueryWithoutSelectionSetThrowsEmptySelectionSetException(): void
    {
        $this->expectException(EmptySelectionSetException::class);

        (string)new Query('device_list');
    }

    public function testNamedRootQueryWithOnlySubQueriesKeepsArguments(): void
    {
        $query = Query::create(
            name: 'device_list',
            selectionSet: [Query::query('interfaces', ['id'])],
            arguments: [['first', 5]],
        );

        $this->assertSame('query{device_list(first: 5){interfaces{id}}}', (string)$query);
    }

    public function testNamedRootQueryWithAlias(): void
    {
        $query = Query::create(
            name: 'device_list',
            alias: 'devices',
            selectionSet: [Query::query('interfaces', ['id'])],
        );

        $this->assertSame('query{devices: device_list{interfaces{id}}}', (string)$query);
    }

    public function testFilteredOutTypeQueryOnlyThrows(): void
    {
        $this->expectException(EmptySelectionSetException::class);

        (string)Query::create(selectionSet: [Query::query('__type', ['name'])])
            ->setOutputFlags(Query::QUERY_FILTER_OUT_TYPE_QUERIES);
    }
}
