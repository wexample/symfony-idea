<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App\Entity;

use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyIdea\Entity\AbstractIdea;
use Wexample\SymfonyIdea\Entity\Traits\IdeaTrialsTrait;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Repository\IdeaRepository;

/**
 * An idea as an application writes one: the base, its trials, and nothing of
 * its own.
 */
#[ORM\Entity(repositoryClass: IdeaRepository::class)]
#[ORM\Table(name: 'idea')]
class Idea extends AbstractIdea
{
    use IdeaTrialsTrait;
}
