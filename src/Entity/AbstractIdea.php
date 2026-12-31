<?php

namespace Wexample\SymfonyIdea\Entity;

use DateTimeImmutable;
use Doctrine\Common\Collections\Collection;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Clock\Clock;
use Wexample\SymfonyContent\Entity\AbstractWritingEntity;
use Wexample\SymfonyIdea\Enum\IdeaSource;
use Wexample\SymfonyIdea\Enum\IdeaState;
use Wexample\SymfonyIdea\Interface\IdeaInterface;
use Wexample\SymfonyIdea\Interface\IdeaTrialInterface;

/**
 * An idea put to the test: a title over why it may hold (its body, in
 * markdown), what it came from, the idea it was born of, where it stands,
 * what is concluded of it for now, and the day to read it again. What was
 * tried of it is its trials (AbstractIdeaTrial), one after the other: a new
 * one leaves the others as they were, and may change the conclusion.
 *
 * The application's own idea extends it — what it adds of its own beside —,
 * an entity in a table of its own, with its trials (IdeaTrialsTrait):
 *
 *     #[ORM\Entity(repositoryClass: IdeaRepository::class)]
 *     #[ORM\Table(name: 'idea')]
 *     class Idea extends AbstractIdea
 *     {
 *         use IdeaTrialsTrait;
 *     }
 *
 * and maps IdeaInterface to it (`doctrine.orm.resolve_target_entities`).
 */
#[ORM\MappedSuperclass]
abstract class AbstractIdea extends AbstractWritingEntity implements IdeaInterface
{
    #[ORM\Column(length: 16, enumType: IdeaState::class)]
    protected IdeaState $state = IdeaState::ToTry;

    #[ORM\Column(length: 16, enumType: IdeaSource::class)]
    protected IdeaSource $source = IdeaSource::Operator;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $sourceDetail = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $sourceUrl = null;

    #[ORM\ManyToOne(targetEntity: IdeaInterface::class)]
    #[ORM\JoinColumn(nullable: true, onDelete: 'SET NULL')]
    protected ?IdeaInterface $parent = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $waitsFor = null;

    #[ORM\Column(type: Types::TEXT, nullable: true)]
    protected ?string $conclusion = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $dateConcluded = null;

    #[ORM\Column(type: Types::DATE_IMMUTABLE, nullable: true)]
    protected ?DateTimeImmutable $dateReview = null;

    public function __construct()
    {
        parent::__construct();
        $this->initializeTrials();
    }

    /** Its trials' list, IdeaTrialsTrait's. */
    abstract protected function initializeTrials(): void;

    /** @return Collection<int, IdeaTrialInterface> what was tried of it, the oldest first */
    abstract public function getTrials(): Collection;

    public function getState(): IdeaState
    {
        return $this->state;
    }

    /** One that no longer waits has nothing left to wait for. */
    public function setState(IdeaState $state): static
    {
        $this->state = $state;

        if (IdeaState::Waiting !== $state) {
            $this->waitsFor = null;
        }

        return $this;
    }

    /** What holds it up, while it is `Waiting`. */
    public function getWaitsFor(): ?string
    {
        return $this->waitsFor;
    }

    /** Nothing is kept of it unless the idea waits: set its state first. */
    public function setWaitsFor(?string $waitsFor): static
    {
        $this->waitsFor = IdeaState::Waiting === $this->state ? self::written($waitsFor) : null;

        return $this;
    }

    public function getSource(): IdeaSource
    {
        return $this->source;
    }

    public function setSource(IdeaSource $source): static
    {
        $this->source = $source;

        return $this;
    }

    /** Which one exactly, in words: whose video, seen when. */
    public function getSourceDetail(): ?string
    {
        return $this->sourceDetail;
    }

    public function setSourceDetail(?string $sourceDetail): static
    {
        $this->sourceDetail = self::written($sourceDetail);

        return $this;
    }

    public function getSourceUrl(): ?string
    {
        return $this->sourceUrl;
    }

    public function setSourceUrl(?string $sourceUrl): static
    {
        $this->sourceUrl = self::written($sourceUrl);

        return $this;
    }

    public function getParent(): ?IdeaInterface
    {
        return $this->parent;
    }

    /** The idea it was born of: never itself nor one born of it, which would leave it as it was. */
    public function setParent(?IdeaInterface $parent): static
    {
        if (null === $parent || ! $this->isAncestorOf($parent)) {
            $this->parent = $parent;
        }

        return $this;
    }

    /** Whether an idea is this one, or was born of it, however far. */
    public function isAncestorOf(IdeaInterface $idea): bool
    {
        for ($one = $idea; null !== $one; $one = $one->getParent()) {
            if ($one === $this) {
                return true;
            }
        }

        return false;
    }

    /** What is concluded of it for now. */
    public function getConclusion(): ?string
    {
        return $this->conclusion;
    }

    /** The day of the conclusion, null as long as there is none. */
    public function getDateConcluded(): ?DateTimeImmutable
    {
        return $this->dateConcluded;
    }

    /**
     * Concluded, on that day — today unless told —, in place of what was
     * concluded before; the same words said again on a day told date it anew.
     * Null takes the conclusion back.
     */
    public function conclude(
        ?string $conclusion,
        ?DateTimeImmutable $day = null
    ): static {
        $conclusion = self::written($conclusion);

        if ($conclusion !== $this->conclusion || null !== $day) {
            $this->conclusion = $conclusion;
            $this->dateConcluded = null === $conclusion ? null : ($day ?? self::today())->setTime(0, 0);
        }

        return $this;
    }

    /** What a form sets: concluded today when the words changed. */
    public function setConclusion(?string $conclusion): static
    {
        return $this->conclude($conclusion);
    }

    /** Whether something was tried since it was last concluded. */
    public function isConclusionBehind(): bool
    {
        $last = $this->getLastTrial();

        return null !== $last && (null === $this->dateConcluded || $this->dateConcluded < $last->getDay());
    }

    /** The day to read it again, when one was chosen. */
    public function getDateReview(): ?DateTimeImmutable
    {
        return $this->dateReview;
    }

    public function setDateReview(?DateTimeImmutable $dateReview): static
    {
        $this->dateReview = $dateReview?->setTime(0, 0);

        return $this;
    }

    /** Whether the day to read it again has come. */
    public function isToReview(): bool
    {
        return null !== $this->dateReview && $this->dateReview <= self::today();
    }

    public function isTried(): bool
    {
        return ! $this->getTrials()->isEmpty();
    }

    /** The latest by its day, whatever order they were written in. */
    public function getLastTrial(): ?IdeaTrialInterface
    {
        $last = null;
        foreach ($this->getTrials() as $trial) {
            if (null === $last || $trial->getDay() >= $last->getDay()) {
                $last = $trial;
            }
        }

        return $last;
    }

    /** How many variants were looked at, all its trials together. */
    public function countVariants(): int
    {
        return array_sum($this->getTrials()->map(static fn (IdeaTrialInterface $trial): int => $trial->getVariants())->toArray());
    }

    /**
     * What it is found by (IdeaRepositoryTrait::findSpeakingOf()): all it
     * says, and what its trials say. An application adds its own.
     *
     * @return list<string|null>
     */
    public function getSearchedTexts(): array
    {
        $texts = [$this->title, $this->body, $this->sourceDetail, $this->waitsFor, $this->conclusion];

        foreach ($this->getTrials() as $trial) {
            array_push($texts, ...$trial->getSearchedTexts());
        }

        return $texts;
    }

    private static function today(): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface(Clock::get()->now())->setTime(0, 0);
    }

    private static function written(?string $text): ?string
    {
        return null === $text || '' === trim($text) ? null : trim($text);
    }
}
