<?php

namespace Cis\GqlBuilder\Tests\Parts;

use Cis\GqlBuilder\Parts\FiltersArgument;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;

class FiltersArgumentTest extends TestCase
{
    public function testRendersAsFiltersObject(): void
    {
        $argument = new FiltersArgument(['name' => ['exact' => '$name']]);

        $this->assertSame('filters: {name: {exact: $name}}', (string)$argument);
    }

    public function testRendersVariableInList(): void
    {
        $argument = new FiltersArgument(['id' => ['in_list' => '$ids']]);

        $this->assertSame('filters: {id: {in_list: $ids}}', (string)$argument);
    }

    public function testRendersInlineList(): void
    {
        $argument = new FiltersArgument(['id' => ['in_list' => [649, 800]]]);

        $this->assertSame('filters: {id: {in_list: [649,800]}}', (string)$argument);
    }

    public function testRendersArrayWithNonSequentialIntKeysAsList(): void
    {
        $ids = array_filter([0 => 1, 3 => 649, 7 => 800], fn($id) => $id > 1);
        $argument = new FiltersArgument(['id' => ['in_list' => $ids]]);

        $this->assertSame('filters: {id: {in_list: [649,800]}}', (string)$argument);
    }

    public function testRequiresArray(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (string)new FiltersArgument('abc');
    }
}
