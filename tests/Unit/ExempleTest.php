<?php

declare(strict_types=1);

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExempleTest extends TestCase
{
    public function testSomething(): void
    {
        $sum = 2 + 3;
        $this->assertEquals(5, $sum);
    }
}
