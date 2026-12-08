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

    public function testRequiresArray(): void
    {
        $this->expectException(InvalidArgumentException::class);

        (string)new FiltersArgument('abc');
    }
}
