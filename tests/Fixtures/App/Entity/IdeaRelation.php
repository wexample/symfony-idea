<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyIdea\Entity\AbstractIdeaRelation;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Enum\PageRelationType;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Repository\IdeaRelationRepository;

/**
 * A relation as an application writes one: the package's types, and its own.
 */
#[ORM\Entity(repositoryClass: IdeaRelationRepository::class)]
#[ORM\Table(name: 'idea_relation')]
#[ORM\UniqueConstraint(columns: ['source_id', 'target_id', 'type'])]
class IdeaRelation extends AbstractIdeaRelation
{
    public static function getTypes(): array
    {
        return [...parent::getTypes(), ...PageRelationType::cases()];
    }
}
