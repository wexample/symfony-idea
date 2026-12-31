<?php

namespace Wexample\SymfonyIdea\Repository\Traits;

use Doctrine\ORM\QueryBuilder;
use Wexample\SymfonyIdea\Class\IdeaMatch;
use Wexample\SymfonyIdea\Class\IdeaTally;
use Wexample\SymfonyIdea\Entity\AbstractIdea;
use Wexample\SymfonyIdea\Enum\IdeaVerdict;
use Wexample\SymfonyIdea\Helper\IdeaWordsHelper;
use Wexample\SymfonyIdea\Interface\IdeaTrialInterface;

/**
 * What an application's repository of ideas answers: those already speaking
 * of something, asked before it is tried, and how much was tried in all.
 */
trait IdeaRepositoryTrait
{
    /**
     * Where an idea stands, as a list sets them in order — the ones at work
     * first, those set aside last —, on a query whose alias is `idea`.
     */
    public const string DQL_STATE = "CASE WHEN idea.state = 'trying' THEN 0"
        ." WHEN idea.state = 'to_try' THEN 1"
        ." WHEN idea.state = 'waiting' THEN 2"
        ." WHEN idea.state = 'kept' THEN 3 ELSE 4 END";

    /**
     * The ideas speaking of what is asked, whole, in what they say and in
     * their trials (AbstractIdea::getSearchedTexts()): those holding every
     * word or, when none does, those holding half of them at least. The most
     * words first, then the most in the title, then the last tried.
     *
     * Read from the words themselves rather than asked of the database: ideas
     * are written one at a time, and the same is found whatever holds them.
     *
     * @return list<IdeaMatch>
     */
    public function findSpeakingOf(string $asked): array
    {
        $sought = IdeaWordsHelper::sought($asked);
        if ([] === $sought) {
            return [];
        }

        $matches = array_map(
            static fn (AbstractIdea $idea): IdeaMatch => IdeaMatch::of($idea, $sought),
            $this->createWholeQueryBuilder()->getQuery()->getResult()
        );
        $matches = array_filter($matches, static fn (IdeaMatch $match): bool => $match->isWhole())
            ?: array_filter($matches, static fn (IdeaMatch $match): bool => $match->isClose());

        usort($matches, static fn (IdeaMatch $a, IdeaMatch $b): int => [$b->found, $b->titled, $b->idea->getLastTrial()?->getDay()]
            <=> [$a->found, $a->titled, $a->idea->getLastTrial()?->getDay()]);

        return $matches;
    }

    /**
     * The ideas as a list reads them, the last trial of each joined as
     * `last` — AbstractIdea::getLastTrial(), null for one never tried —, so
     * that its day and its verdict order the list. Each idea once.
     */
    protected function createLastTriedQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('idea')
            ->leftJoin('idea.trials', 'last', 'WITH', sprintf(
                'NOT EXISTS (SELECT later.id FROM %s later WHERE later.idea = last.idea AND ('
                .'later.day > last.day'
                .' OR (later.day = last.day AND later.dateCreated > last.dateCreated)'
                .' OR (later.day = last.day AND later.dateCreated = last.dateCreated AND later.id > last.id)))',
                IdeaTrialInterface::class
            ));
    }

    /** Every idea with its trials, read at once; an application joins what its own searched texts read. */
    protected function createWholeQueryBuilder(): QueryBuilder
    {
        return $this->createQueryBuilder('idea')
            ->leftJoin('idea.trials', 'trial')
            ->addSelect('trial');
    }

    /** How much was tried of all of them, against what chance alone would make hold. */
    public function tally(): IdeaTally
    {
        $entityManager = $this->getEntityManager();
        // By how many variants they looked at: what chance does depends on it alone.
        $rows = $entityManager->createQueryBuilder()
            ->select('trial.variants AS variants')
            ->addSelect('COUNT(trial.id) AS trials')
            ->addSelect('SUM(CASE WHEN trial.verdict = :holds THEN 1 ELSE 0 END) AS holding')
            ->from(IdeaTrialInterface::class, 'trial')
            ->groupBy('trial.variants')
            ->setParameter('holds', IdeaVerdict::Holds)
            ->getQuery()
            ->getArrayResult();
        $tried = $entityManager->createQueryBuilder()
            ->select('COUNT(DISTINCT trial.idea)')
            ->from(IdeaTrialInterface::class, 'trial')
            ->getQuery()
            ->getSingleScalarResult();

        $trials = $variants = $holding = 0;
        $byChance = 0.0;
        foreach ($rows as $row) {
            $trials += (int) $row['trials'];
            $variants += (int) $row['trials'] * (int) $row['variants'];
            $holding += (int) $row['holding'];
            $byChance += (int) $row['trials'] * IdeaTally::chanceOfOnePassing((int) $row['variants']);
        }

        return new IdeaTally($this->count([]), (int) $tried, $trials, $variants, $holding, $byChance);
    }
}
