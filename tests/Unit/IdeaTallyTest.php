<?php

namespace Wexample\SymfonyIdea\Tests\Unit;

use PHPUnit\Framework\Attributes\DataProvider;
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

    #[DataProvider('counts')]
    public function testWhatHoldsIsReadAgainstWhatChanceWouldDo(int $holding, float $byChance, float $chance, bool $beats): void
    {
        $tally = new IdeaTally(10, 8, 20, 40, $holding, $byChance);

        $this->assertEqualsWithDelta($chance, $tally->chanceOfAsMany(), 1e-3);
        $this->assertSame($beats, $tally->beatsChance());
    }

    /**
     * @return iterable<string, array{int, float, float, bool}>
     */
    public static function counts(): iterable
    {
        yield 'nothing tried' => [0, 0.0, 1.0, false];
        yield 'nothing holds' => [0, 1.9, 1.0, false];
        yield 'one where half a one is expected' => [1, 0.6, 0.451, false];
        yield 'twice what is expected, of few' => [4, 1.9, 0.125, false];
        yield 'three times what is expected' => [6, 1.9, 0.013, true];
        yield 'twice what is expected, of many' => [20, 10.0, 0.003, true];
        yield 'thousands of trials' => [1100, 1000.0, 0.001, true];
    }
}
