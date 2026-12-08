<?php

namespace Cis\GqlBuilder\Tests\Utils;

use Cis\GqlBuilder\Utils\StringFormatter;
use PHPUnit\Framework\TestCase;

class StringFormatterTest extends TestCase
{
    public function testCleanSpaces(): void
    {
        $this->assertSame('a b c', StringFormatter::cleanSpaces('a  b     c'));
        $this->assertSame('a b', StringFormatter::cleanSpaces('a b'));
        $this->assertSame('', StringFormatter::cleanSpaces(''));
    }
}
