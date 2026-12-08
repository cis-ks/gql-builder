<?php

namespace Cis\GqlBuilder\Tests\Parts;

use Cis\GqlBuilder\FragmentReference;
use Cis\GqlBuilder\Parts\SelectionSet;
use Cis\GqlBuilder\Query;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class SelectionSetTest extends TestCase
{
    public function testStringFields(): void
    {
        $set = new SelectionSet(['id', 'name']);

        $this->assertSame('id name', (string)$set);
        $this->assertSame(2, $set->count());
        $this->assertTrue($set->hasFields());
    }

    public function testEmpty(): void
    {
        $set = new SelectionSet();

        $this->assertSame('', (string)$set);
        $this->assertSame(0, $set->count());
        $this->assertFalse($set->hasFields());
    }

    public function testSubQueryIsNested(): void
    {
        $set = new SelectionSet([(new Query('interfaces'))->setSelectionSet(['id'])]);

        $this->assertSame('interfaces{id}', (string)$set);
        $this->assertFalse($set->hasFields());
    }

    public function testFragmentReferenceIsAllowed(): void
    {
        $set = new SelectionSet(['id', new FragmentReference('DeviceFields')]);

        $this->assertSame('id ...DeviceFields', (string)$set);
    }

    public function testInvalidSelectionThrows(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (string)new SelectionSet([42]);
    }

    public function testMergeKeepsOriginalOrder(): void
    {
        $first = new SelectionSet([0 => 'a', 2 => 'c']);
        $second = new SelectionSet([1 => 'b']);

        $this->assertSame('a b c', (string)$first->merge($second));
    }
}
