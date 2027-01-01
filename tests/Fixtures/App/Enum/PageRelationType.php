<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App\Enum;

use Wexample\SymfonyIdea\Interface\IdeaRelationTypeInterface;

/**
 * What an application adds of its own: here, two ideas resting on the same
 * cache, lost together when it is emptied.
 */
enum PageRelationType: string implements IdeaRelationTypeInterface
{
    case SameCache = 'same_cache';

    public function getInverse(): string
    {
        return $this->value;
    }
}
