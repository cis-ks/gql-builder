<?php

namespace Cis\GqlBuilder\Tests;

use Cis\GqlBuilder\Exceptions\UnsupportedOperationException;
use Cis\GqlBuilder\Fragment;
use Cis\GqlBuilder\FragmentReference;
use Cis\GqlBuilder\InlineFragment;
use Cis\GqlBuilder\Parts\Argument;
use Cis\GqlBuilder\Query;
use PHPUnit\Framework\TestCase;

class FragmentTest extends TestCase
{
    public function testFragment(): void
    {
        $fragment = Query::fragment('DeviceFields', 'DeviceType', ['id', 'name']);

        $this->assertInstanceOf(Fragment::class, $fragment);
        $this->assertSame('fragment DeviceFields on DeviceType {id name}', (string)$fragment);
    }

    public function testRootQueryWithFragment(): void
    {
        $query = Query::root(
            selectionSet: [Query::query('device_list', [new FragmentReference('DeviceFields')])],
            fragments: [Query::fragment('DeviceFields', 'DeviceType', ['id', 'name'])],
        );

        $this->assertSame(
            'query{device_list{...DeviceFields}}' . PHP_EOL . 'fragment DeviceFields on DeviceType {id name}',
            (string)$query
        );
    }

    public function testSetFragmentsRejectsNonFragments(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        (new Query())->setFragments(['abc']);
    }

    public function testInlineFragment(): void
    {
        $fragment = (new InlineFragment('VirtualMachineType'))->setSelectionSet(['id', 'cluster']);

        $this->assertSame('... on VirtualMachineType{id cluster}', (string)$fragment);
    }

    public function testInlineFragmentWithinQuery(): void
    {
        $query = Query::create(selectionSet: [
            Query::query('object', [
                'id',
                (new InlineFragment('DeviceType'))->setSelectionSet(['serial']),
            ]),
        ]);

        $this->assertSame('query{object{id ... on DeviceType{serial}}}', (string)$query);
    }

    public function testInlineFragmentWithEmptySelectionSetIsSpread(): void
    {
        $fragment = (new InlineFragment('DeviceFields'))->setSelectionSet([]);

        $this->assertSame('...DeviceFields', (string)$fragment);
        $this->assertSame('...DeviceFields', (string)new InlineFragment('DeviceFields'));
    }

    public function testInlineFragmentRejectsArguments(): void
    {
        $this->expectException(UnsupportedOperationException::class);

        (new InlineFragment('DeviceType'))->setArguments([new Argument('a', 1)]);
    }

    public function testInlineFragmentRejectsVariables(): void
    {
        $this->expectException(UnsupportedOperationException::class);

        (new InlineFragment('DeviceType'))->setVariables([]);
    }

    public function testFragmentReference(): void
    {
        $this->assertSame('...DeviceFields', (string)new FragmentReference('DeviceFields'));
    }

    public function testFragmentReferenceRejectsSelectionSet(): void
    {
        $this->expectException(UnsupportedOperationException::class);

        (new FragmentReference('DeviceFields'))->setSelectionSet(['id']);
    }

    public function testRootQueryWithFragmentGivenAsArray(): void
    {
        $query = Query::root(
            selectionSet: [Query::query('device_list', [new FragmentReference('DeviceFields')])],
            fragments: [['DeviceFields', 'DeviceType', ['id']]],
        );

        $this->assertStringContainsString('fragment DeviceFields on DeviceType {id}', (string)$query);
    }
}
