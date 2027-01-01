<?php

namespace Wexample\SymfonyIdea\Repository\Traits;

use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Types\UuidType;
use Wexample\SymfonyIdea\Entity\AbstractIdea;
use Wexample\SymfonyIdea\Entity\AbstractIdeaRelation;
use Wexample\SymfonyIdea\Interface\IdeaInterface;
use Wexample\SymfonyIdea\Interface\IdeaRelationTypeInterface;

/**
 * What an application's repository of relations between ideas answers, each
 * read from whichever of its two ideas is asked about.
 */
trait IdeaRelationRepositoryTrait
{
    /** @return list<AbstractIdeaRelation> those of an idea, type by type as they are listed, the first written first */
    public function findOf(AbstractIdea $idea): array
    {
        $relations = $this->createTiedQueryBuilder()
            ->where('relation.source = :idea OR relation.target = :idea')
            ->setParameter('idea', $idea->getId(), UuidType::NAME)
            ->getQuery()
            ->getResult();
        $order = array_flip($this->getClassName()::getWords());

        usort($relations, static fn (AbstractIdeaRelation $a, AbstractIdeaRelation $b): int => $order[$a->getWord($idea)] <=> $order[$b->getWord($idea)]);

        return $relations;
    }

    /** The one of a type between two ideas, whichever way it was written: there is never more than one. */
    public function findBetween(
        IdeaInterface $idea,
        IdeaInterface $other,
        IdeaRelationTypeInterface $type
    ): ?AbstractIdeaRelation {
        return $this->findOneBy(['source' => $idea, 'target' => $other, 'type' => $type->value])
            ?? $this->findOneBy(['source' => $other, 'target' => $idea, 'type' => $type->value]);
    }

    /** @return list<IdeaInterface> the ideas a type ties to one, from each to the next however far, the nearest first, itself left out */
    public function findTied(
        IdeaInterface $idea,
        IdeaRelationTypeInterface $type
    ): array {
        $relations = $this->createTiedQueryBuilder()
            ->where('relation.type = :type')
            ->setParameter('type', $type->value)
            ->getQuery()
            ->getResult();

        $tied = [$idea];
        // It grows as it is read: each idea found is followed in its turn.
        for ($at = 0; $at < count($tied); ++$at) {
            foreach ($relations as $relation) {
                if ($relation->isOf($tied[$at]) && ! in_array($relation->getOther($tied[$at]), $tied, true)) {
                    $tied[] = $relation->getOther($tied[$at]);
                }
            }
        }

        return array_slice($tied, 1);
    }

    /** The relations, each with its two ideas read at once, the first written first. */
    private function createTiedQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('relation')
            ->join('relation.source', 'source')
            ->addSelect('source')
            ->join('relation.target', 'target')
            ->addSelect('target')
            ->orderBy('relation.dateCreated')
            ->addOrderBy('relation.id');
    }
}
