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

    /** @return list<Idea> as a list would set them: the last tried first, those never tried last */
    public function findLastTriedFirst(): array
    {
        return $this->createLastTriedQueryBuilder()
            ->addSelect('CASE WHEN last.day IS NULL THEN 1 ELSE 0 END AS HIDDEN untried')
            ->orderBy('untried')
            ->addOrderBy('last.day', 'DESC')
            ->getQuery()
            ->getResult();
    }
}
