<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App\Repository;

use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyIdea\Repository\Traits\IdeaRelationRepositoryTrait;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\IdeaRelation;

class IdeaRelationRepository extends AbstractRepository
{
    use IdeaRelationRepositoryTrait;

    public static function getEntityClassName(): string
    {
        return IdeaRelation::class;
    }
}
