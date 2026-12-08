<?php

namespace Cis\GqlBuilder\Tests\Parts;

use Cis\GqlBuilder\Interfaces\PaginationArgumentInterface;
use Cis\GqlBuilder\Parts\PaginationArgument;
use Cis\GqlBuilder\Query;
use PHPUnit\Framework\TestCase;

class PaginationArgumentTest extends TestCase
{
    public function testImplementsInterface(): void
    {
        $this->assertInstanceOf(PaginationArgumentInterface::class, new PaginationArgument(10, 0));
    }

    public function testDefaultKeys(): void
    {
        $this->assertSame('pagination: {offset: 0,limit: 10}', (string)new PaginationArgument(10, 0));
    }

    public function testCustomKeys(): void
    {
        $argument = new PaginationArgument(5, 20, 'page', 'skip', 'take');

        $this->assertSame('page: {skip: 20,take: 5}', (string)$argument);
    }

    public function testVariables(): void
    {
        $this->assertSame(
            'pagination: {offset: $offset,limit: $limit}',
            (string)new PaginationArgument('$limit', '$offset')
        );
    }

    public function testSetLimitAndOffset(): void
    {
        $argument = new PaginationArgument(10, 0);
        $argument->setLimit(50);
        $argument->setOffset('$offset');

        $this->assertSame('pagination: {offset: $offset,limit: 50}', (string)$argument);
    }

    public function testEnablePaginationKeepsOtherArguments(): void
    {
        $query = Query::query('device_list', ['id'], arguments: [['first', 5]]);
        $query->enablePagination(new PaginationArgument(10, 0));

        $this->assertSame('device_list(first: 5, pagination: {offset: 0,limit: 10}){id}', (string)$query);
    }

    public function testEnablePaginationReplacesExistingPagination(): void
    {
        $query = Query::query('device_list', ['id'], arguments: [new PaginationArgument(1, 2)]);
        $query->enablePagination(new PaginationArgument(10, 0));

        $this->assertSame('device_list(pagination: {offset: 0,limit: 10}){id}', (string)$query);
    }

    public function testQueryDelegatesLimitAndOffsetToPaginator(): void
    {
        $query = Query::query('device_list', ['id']);
        $query->enablePagination(new PaginationArgument(10, 0));
        $query->setLimit(25);
        $query->setOffset(50);

        $this->assertSame('device_list(pagination: {offset: 50,limit: 25}){id}', (string)$query);
    }

    public function testSetLimitWithoutPaginatorIsNoop(): void
    {
        $query = Query::query('device_list', ['id']);
        $query->setLimit(25);
        $query->setOffset(50);

        $this->assertSame('device_list{id}', (string)$query);
    }
}
