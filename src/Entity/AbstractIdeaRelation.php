<?php

namespace Wexample\SymfonyIdea\Entity;

use DateTimeImmutable;
use Doctrine\DBAL\Types\Types;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use LogicException;
use Symfony\Component\Clock\Clock;
use Wexample\SymfonyHelpers\Entity\AbstractEntity;
use Wexample\SymfonyIdea\Enum\IdeaRelationType;
use Wexample\SymfonyIdea\Interface\IdeaInterface;
use Wexample\SymfonyIdea\Interface\IdeaRelationTypeInterface;

/**
 * What an idea is to another, and why, in a sentence: written once, read
 * from both. Each type has a word for either end — `improves` from the
 * source, `improved_by` from the target —, one alone when it says the same
 * from both.
 *
 * The application's own relation extends it, in a table of its own where two
 * ideas are tied by a type once, and adds its types to the package's:
 *
 *     #[ORM\Entity(repositoryClass: IdeaRelationRepository::class)]
 *     #[ORM\Table(name: 'idea_relation')]
 *     #[ORM\UniqueConstraint(columns: ['source_id', 'target_id', 'type'])]
 *     class IdeaRelation extends AbstractIdeaRelation
 *     {
 *         public static function getTypes(): array
 *         {
 *             return [...parent::getTypes(), ...PageRelationType::cases()];
 *         }
 *     }
 *
 * Written the other way round it would be there twice, which no constraint
 * sees: whoever writes one asks for it first
 * (IdeaRelationRepositoryTrait::findBetween()).
 */
#[ORM\MappedSuperclass]
abstract class AbstractIdeaRelation extends AbstractEntity
{
    #[ORM\ManyToOne(targetEntity: IdeaInterface::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected IdeaInterface $source;

    #[ORM\ManyToOne(targetEntity: IdeaInterface::class)]
    #[ORM\JoinColumn(nullable: false, onDelete: 'CASCADE')]
    protected IdeaInterface $target;

    /** The value of one of `getTypes()`: several enums make them, which no column maps. */
    #[ORM\Column(length: 32)]
    protected string $type;

    #[ORM\Column(type: Types::TEXT)]
    protected string $why;

    #[ORM\Column(type: Types::DATETIME_IMMUTABLE)]
    protected DateTimeImmutable $dateCreated;

    public function __construct(
        IdeaInterface $source,
        IdeaRelationTypeInterface $type,
        IdeaInterface $target,
        string $why
    ) {
        parent::__construct();

        if ($source === $target) {
            throw new InvalidArgumentException('An idea is tied to another one, never to itself.');
        }

        $this->dateCreated = DateTimeImmutable::createFromInterface(Clock::get()->now());
        $this->source = $source;
        $this->type = $type->value;
        $this->target = $target;
        $this->setWhy($why);
    }

    /** The same, told from either end by its word: `improved_by`, the other is the source. */
    public static function told(
        IdeaInterface $idea,
        string $word,
        IdeaInterface $other,
        string $why
    ): static {
        $type = static::findType($word)
            ?? throw new InvalidArgumentException(sprintf('"%s" is none of %s.', $word, implode(', ', static::getWords())));

        return $word === $type->value
            ? new static($idea, $type, $other, $why)
            : new static($other, $type, $idea, $why);
    }

    /**
     * What an idea may be to another, in the order they are listed: an
     * application adds its own.
     *
     * @return list<IdeaRelationTypeInterface>
     */
    public static function getTypes(): array
    {
        return IdeaRelationType::cases();
    }

    /** @return list<string> every word they are told by, from either end */
    public static function getWords(): array
    {
        $words = [];
        foreach (static::getTypes() as $type) {
            array_push($words, $type->value, $type->getInverse());
        }

        return array_values(array_unique($words));
    }

    /** The type told by a word, from either end; null when none is. */
    public static function findType(string $word): ?IdeaRelationTypeInterface
    {
        return array_find(
            static::getTypes(),
            static fn (IdeaRelationTypeInterface $type): bool => in_array($word, [$type->value, $type->getInverse()], true)
        );
    }

    public function getSource(): IdeaInterface
    {
        return $this->source;
    }

    public function getTarget(): IdeaInterface
    {
        return $this->target;
    }

    public function getType(): IdeaRelationTypeInterface
    {
        return static::findType($this->type)
            ?? throw new LogicException(sprintf('"%s" is no longer a type of relation.', $this->type));
    }

    /** Whether it ties that idea, from either end. */
    public function isOf(IdeaInterface $idea): bool
    {
        return $idea === $this->source || $idea === $this->target;
    }

    /** The idea that one is tied to. */
    public function getOther(IdeaInterface $idea): IdeaInterface
    {
        if (! $this->isOf($idea)) {
            throw new InvalidArgumentException('This relation ties two other ideas.');
        }

        return $idea === $this->source ? $this->target : $this->source;
    }

    /** What that idea is to the other, in a word. */
    public function getWord(IdeaInterface $idea): string
    {
        return $this->getOther($idea) === $this->target ? $this->type : $this->getType()->getInverse();
    }

    public function getWhy(): string
    {
        return $this->why;
    }

    public function setWhy(string $why): static
    {
        if ('' === trim($why)) {
            throw new InvalidArgumentException('What ties two ideas says why.');
        }
        $this->why = trim($why);

        return $this;
    }

    public function getDateCreated(): DateTimeImmutable
    {
        return $this->dateCreated;
    }
}
