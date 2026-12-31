<?php

namespace Wexample\SymfonyIdea\Class;

use Wexample\SymfonyIdea\Entity\AbstractIdea;
use Wexample\SymfonyIdea\Helper\IdeaWordsHelper;

/**
 * An idea found by words: how many of those asked it speaks of, and how many
 * its title does.
 */
final readonly class IdeaMatch
{
    public function __construct(
        public AbstractIdea $idea,
        public int $asked,
        public int $found,
        public int $titled
    ) {
    }

    /** @param list<string> $sought IdeaWordsHelper::sought() */
    public static function of(
        AbstractIdea $idea,
        array $sought
    ): self {
        return new self(
            $idea,
            count($sought),
            IdeaWordsHelper::countHeld($sought, implode("\n", $idea->getSearchedTexts())),
            IdeaWordsHelper::countHeld($sought, (string) $idea->getTitle())
        );
    }

    /** Whether it speaks of every word asked. */
    public function isWhole(): bool
    {
        return $this->found === $this->asked;
    }

    /** Whether it speaks of half of them at least: what is still worth reading when nothing holds them all. */
    public function isClose(): bool
    {
        return $this->found > 0 && $this->found * 2 >= $this->asked;
    }
}
