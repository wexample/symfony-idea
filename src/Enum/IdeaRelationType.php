<?php

namespace Wexample\SymfonyIdea\Enum;

use Wexample\SymfonyIdea\Interface\IdeaRelationTypeInterface;

/**
 * What an idea may be to another, whatever they are about. The one it was
 * born of is told apart (`AbstractIdea::getParent()`), and none says that an
 * idea proves another wrong: a trial does, with its figures.
 */
enum IdeaRelationType: string implements IdeaRelationTypeInterface
{
    /** It makes the other better, and is worth nothing without one to work on. */
    case Improves = 'improves';

    /** The two cannot both hold. */
    case Contradicts = 'contradicts';

    public function getInverse(): string
    {
        return match ($this) {
            self::Improves => 'improved_by',
            self::Contradicts => $this->value,
        };
    }
}
