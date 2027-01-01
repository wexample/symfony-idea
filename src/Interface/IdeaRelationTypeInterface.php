<?php

namespace Wexample\SymfonyIdea\Interface;

use BackedEnum;

/**
 * An enum of what an idea may be to another: this package's
 * (IdeaRelationType), and those an application adds, proper to what its
 * ideas are about (AbstractIdeaRelation::getTypes()).
 */
interface IdeaRelationTypeInterface extends BackedEnum
{
    /**
     * The word it is told by from the other idea: when one `improves`
     * another, that one is `improved_by` it. Its own value when it says the
     * same from both.
     */
    public function getInverse(): string;
}
