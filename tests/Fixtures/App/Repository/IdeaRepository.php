<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App\Repository;

use Wexample\SymfonyHelpers\Repository\AbstractRepository;
use Wexample\SymfonyIdea\Repository\Traits\IdeaRepositoryTrait;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\Idea;

class IdeaRepository extends AbstractRepository
{
    use IdeaRepositoryTrait;

    public static function getEntityClassName(): string
    {
        return Idea::class;
    }
}
