<?php

namespace Wexample\SymfonyIdea\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Symfony\Component\Clock\Clock;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyIdea\Enum\IdeaVerdict;
use Wexample\SymfonyIdea\Interface\IdeaInterface;
use Wexample\SymfonyIdea\Interface\IdeaTrialInterface;

/**
 * One trial of an idea: the day, the rule tried — exact enough to be tried
 * again as it was —, what it was tried on, what came out, and what that says
 * of the idea.
 *
 * With what its result is worth: whether the rule was written before its
 * figures were looked at, how many variants were looked at to get there —
 * the more there are, the likelier one passes by luck (IdeaTally) —, and the
 * share of chance measured, when it was.
 *
 * Written once, nothing changes it: something else tried is another trial.
 *
 * The application's own trial extends it with its own figures, in a table of
 * its own, and maps IdeaTrialInterface to it
 * (`doctrine.orm.resolve_target_entities`).
 */
#[ORM\MappedSuperclass]
abstract class AbstractIdeaTrial extends AbstractEntity implements IdeaTrialInterface
{
    #[ORM\ManyToOne(targetEntity: IdeaInterface::class, inversedBy: 'trials')]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected IdeaInterface $idea;

    #[ORM\Column(type: Types::DATE_IMMUTABLE)]
    protected DateTimeImmutable $day;

    #[ORM\Column(type: Types::TEXT)]
    protected string $rule;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $scope;

    #[ORM\Column(type: Types::BOOLEAN)]
    protected bool $writtenBefore;

    #[ORM\Column(type: Types::INTEGER)]
    protected int $variants;

    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    protected ?float $chance;

    #[ORM\Column(length: 16, enumType: IdeaVerdict::class)]
    protected IdeaVerdict $verdict;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $result;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $origin;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    protected DateTimeImmutable $dateCreated;

    /**
     * @param bool                   $writtenBefore whether the rule was written before its figures were looked at
     * @param int                    $variants      how many were looked at, this one included
     * @param DateTimeImmutable|null $day           today unless told
     * @param string|null            $scope         what it was tried on, in words
     * @param float|null             $chance        how likely chance alone does as well, in percent; null when not measured
     * @param string|null            $result        what came out, in words, beyond the figures
     * @param string|null            $origin        where its figures come from: a script, a page
     */
    public function __construct(
        IdeaInterface $idea,
        string $rule,
        IdeaVerdict $verdict,
        bool $writtenBefore,
        int $variants,
        ?DateTimeImmutable $day = null,
        ?string $scope = null,
        ?float $chance = null,
        ?string $result = null,
        ?string $origin = null
    ) {
        parent::__construct();

        if ('' === trim($rule)) {
            throw new InvalidArgumentException('A trial says the rule it tried.');
        }
        if ($variants < 1) {
            throw new InvalidArgumentException('A trial looks at one variant at least.');
        }
        if (null !== $chance && ($chance < 0 || $chance > 100)) {
            throw new InvalidArgumentException('A share of chance goes from 0 to 100 percent.');
        }

        $this->dateCreated = DateTimeImmutable::createFromInterface(Clock::get()->now());
        $this->idea = $idea;
        $this->rule = trim($rule);
        $this->verdict = $verdict;
        $this->writtenBefore = $writtenBefore;
        $this->variants = $variants;
        $this->day = ($day ?? $this->dateCreated)->setTime(0, 0);
        $this->scope = self::written($scope);
        $this->chance = $chance;
        $this->result = self::written($result);
        $this->origin = self::written($origin);
    }

    public function getIdea(): IdeaInterface
    {
        return $this->idea;
    }

    public function getDay(): DateTimeImmutable
    {
        return $this->day;
    }

    public function getRule(): string
    {
        return $this->rule;
    }

    public function getScope(): ?string
    {
        return $this->scope;
    }

    public function isWrittenBefore(): bool
    {
        return $this->writtenBefore;
    }

    public function getVariants(): int
    {
        return $this->variants;
    }

    public function getChance(): ?float
    {
        return $this->chance;
    }

    public function getVerdict(): IdeaVerdict
    {
        return $this->verdict;
    }

    public function getResult(): ?string
    {
        return $this->result;
    }

    public function getOrigin(): ?string
    {
        return $this->origin;
    }

    /** When it was written down, whatever the day it tells of. */
    public function getDateCreated(): DateTimeImmutable
    {
        return $this->dateCreated;
    }

    public function getSearchedTexts(): array
    {
        return [$this->rule, $this->scope, $this->result, $this->origin];
    }

    private static function written(?string $text): ?string
    {
        return null === $text || '' === trim($text) ? null : trim($text);
    }
}
