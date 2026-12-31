<?php

namespace Wexample\SymfonyIdea\Tests\Fixtures\App\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Wexample\SymfonyIdea\Entity\AbstractIdeaTrial;
use Wexample\SymfonyIdea\Enum\IdeaVerdict;

/**
 * A trial as an application writes one: here, how long a page took.
 */
#[ORM\Entity]
#[ORM\Table(name: 'idea_trial')]
class IdeaTrial extends AbstractIdeaTrial
{
    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $seconds;

    public function __construct(
        Idea $idea,
        string $rule,
        IdeaVerdict $verdict = IdeaVerdict::Lead,
        bool $writtenBefore = true,
        int $variants = 1,
        ?DateTimeImmutable $day = null,
        ?string $scope = null,
        ?float $seconds = null
    ) {
        parent::__construct($idea, $rule, $verdict, $writtenBefore, $variants, $day, $scope);
        $this->seconds = $seconds;
    }

    public function getSeconds(): ?float
    {
        return $this->seconds;
    }
}
