<?php

namespace Wexample\SymfonyIdea\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyIdea\Class\IdeaTally;

class IdeaTallyTest extends TestCase
{
    public function testTheMoreVariantsTheLikelierOnePassesByChance(): void
    {
        $this->assertEqualsWithDelta(0.05, IdeaTally::chanceOfOnePassing(1), 1e-9);
        $this->assertEqualsWithDelta(0.1855, IdeaTally::chanceOfOnePassing(4), 1e-4);
        $this->assertGreaterThan(0.99, IdeaTally::chanceOfOnePassing(100));
        $this->assertLessThan(1, IdeaTally::chanceOfOnePassing(100));
    }

    public function testWhatHoldsIsReadAgainstWhatChanceWouldDo(): void
    {
        $this->assertTrue((new IdeaTally(10, 8, 20, 40, holding: 3, byChance: 1.9))->beatsChance());
        $this->assertFalse((new IdeaTally(10, 8, 20, 40, holding: 1, byChance: 1.9))->beatsChance());
    }
}
