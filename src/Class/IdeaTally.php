<?php

namespace Wexample\SymfonyIdea\Class;

/**
 * How much was tried, and how much of what holds chance alone would have
 * made hold: the guard against trying until something passes.
 *
 * A rule worth nothing still passes one time in twenty (`ADMITTED_CHANCE`),
 * and a trial looking at several variants gives chance as many goes: four
 * tried, and nearly one time in five one of them passes. Summed over the
 * trials, it is how many of them would hold were no idea worth anything.
 * Variants close to one another give it fewer goes than that: read it as the
 * most chance would do.
 */
final readonly class IdeaTally
{
    /** How likely a rule worth nothing passes, in percent: the usual bar of a test. */
    public const float ADMITTED_CHANCE = 5.0;

    /**
     * @param int   $ideas    every idea written down
     * @param int   $tried    those something was tried of
     * @param int   $trials   how many trials, all ideas together
     * @param int   $variants how many variants they looked at
     * @param int   $holding  how many trials hold
     * @param float $byChance how many would, by chance alone
     */
    public function __construct(
        public int $ideas,
        public int $tried,
        public int $trials,
        public int $variants,
        public int $holding,
        public float $byChance
    ) {
    }

    /** How likely one variant at least passes by chance, from 0 to 1, when so many are looked at. */
    public static function chanceOfOnePassing(int $variants): float
    {
        return 1 - (1 - self::ADMITTED_CHANCE / 100) ** $variants;
    }

    /**
     * How likely chance alone makes as many trials hold, from 0 to 1, were no
     * idea worth anything: two where one is expected say little, ten where
     * five are say a lot. Read on Poisson's law, on the safe side for trials
     * chance favours unequally.
     */
    public function chanceOfAsMany(): float
    {
        $fewer = 0.0;
        // How likely so many hold, none at first, as a logarithm: thousands of trials fit in it.
        $likelihood = -$this->byChance;
        for ($held = 1; $held <= $this->holding; ++$held) {
            $fewer += exp($likelihood);
            $likelihood += log($this->byChance / $held);
        }

        return max(0.0, 1 - $fewer);
    }

    /** Whether more hold than chance explains, by the bar each rule is held to. */
    public function beatsChance(): bool
    {
        return 100 * $this->chanceOfAsMany() < self::ADMITTED_CHANCE;
    }
}
