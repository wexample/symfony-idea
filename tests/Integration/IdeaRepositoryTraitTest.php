<?php

namespace Wexample\SymfonyIdea\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Wexample\SymfonyIdea\Class\IdeaMatch;
use Wexample\SymfonyIdea\Enum\IdeaState;
use Wexample\SymfonyIdea\Enum\IdeaVerdict;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\Idea;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\IdeaTrial;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Repository\IdeaRepository;

class IdeaRepositoryTraitTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;

    private IdeaRepository $ideas;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->ideas = self::getContainer()->get(IdeaRepository::class);
    }

    public function testAnIdeaSetAsideIsFoundWithWhatWasTriedOfIt(): void
    {
        $idea = $this->idea('Acheter après les résultats d’entreprises', IdeaState::SetAside)->conclude('Rien de plus que le marché');
        $idea->addTrial(new IdeaTrial($idea, 'Achetée à l’ouverture du lendemain', IdeaVerdict::Fails));
        $this->idea('Le dollar faible trie les replis');
        $this->save();

        $found = $this->ideas->findSpeakingOf('résultats d\'entreprises');

        $this->assertSame(['Acheter après les résultats d’entreprises'], $this->titles($found));
        $this->assertSame(IdeaState::SetAside, $found[0]->idea->getState());
        $this->assertCount(1, $found[0]->idea->getTrials());
    }

    public function testWhatIsAskedIsLookedForInTheTrialsToo(): void
    {
        $idea = $this->idea('Le repli acheté');
        $idea->addTrial(new IdeaTrial($idea, 'Sous la moyenne de 100 jours', scope: 'douze cryptos'));
        $this->idea('Le repli vendu');
        $this->save();

        $this->assertSame(['Le repli acheté'], $this->titles($this->ideas->findSpeakingOf('repli cryptos moyenne')));
    }

    public function testTheClosestAreGivenWhenNoneHoldsEveryWord(): void
    {
        $this->idea('Le dollar qui baisse pousse les pays émergents');
        $this->idea('Le dollar et le pétrole');
        $this->idea('La saison du pétrole');
        $this->save();

        $found = $this->ideas->findSpeakingOf('dollar faible émergents');
        $this->assertSame(['Le dollar qui baisse pousse les pays émergents'], $this->titles($found));
        $this->assertSame([3, 2, false], [$found[0]->asked, $found[0]->found, $found[0]->isWhole()]);

        // One holds them all: the others are not given.
        $this->assertSame(['Le dollar et le pétrole'], $this->titles($this->ideas->findSpeakingOf('dollar pétrole')));
        $this->assertSame([], $this->ideas->findSpeakingOf('blé'));
        $this->assertSame([], $this->ideas->findSpeakingOf('  '));
    }

    public function testTheTitleComesFirstThenTheLastTried(): void
    {
        $told = $this->idea('Le repli acheté')->conclude('Le dollar n’y change rien');
        $told->addTrial(new IdeaTrial($told, 'Tous les jours', day: new DateTimeImmutable('2026-12-20')));
        $old = $this->idea('Le dollar faible');
        $old->addTrial(new IdeaTrial($old, 'Sous sa moyenne', day: new DateTimeImmutable('2026-03-01')));
        $late = $this->idea('Le dollar fort');
        $late->addTrial(new IdeaTrial($late, 'Sur sa moyenne', day: new DateTimeImmutable('2026-12-01')));
        $this->idea('Le dollar, jamais essayé');
        $this->save();

        $this->assertSame(
            ['Le dollar fort', 'Le dollar faible', 'Le dollar, jamais essayé', 'Le repli acheté'],
            $this->titles($this->ideas->findSpeakingOf('dollar'))
        );
    }

    public function testAListIsSetByTheLastTrialOfEachEachIdeaOnce(): void
    {
        // Written in the same second, of the same day: one of them is still the last.
        self::mockTime('2026-12-30 18:30:00');
        $often = $this->idea('Souvent');
        foreach (['a', 'b', 'c'] as $rule) {
            $often->addTrial(new IdeaTrial($often, $rule));
        }
        $this->idea('Jamais');
        $once = $this->idea('Une fois');
        $once->addTrial(new IdeaTrial($once, 'd', day: new DateTimeImmutable('2026-03-01')));
        $lately = $this->idea('Hier');
        $lately->addTrial(new IdeaTrial($lately, 'e', day: new DateTimeImmutable('2026-12-29')));
        $lately->addTrial(new IdeaTrial($lately, 'f', day: new DateTimeImmutable('2025-01-01')));
        $this->save();

        $ideas = $this->ideas->findLastTriedFirst();

        $this->assertSame(['Souvent', 'Hier', 'Une fois', 'Jamais'], array_map(static fn (Idea $idea): string => $idea->getTitle(), $ideas));
        // The trials are left to be read whole: the one joined to set the order is not all of them.
        $this->assertCount(3, $ideas[0]->getTrials());
        $this->assertSame('c', $ideas[0]->getLastTrial()->getRule());
    }

    public function testWhatWasTriedIsCountedAgainstChance(): void
    {
        $first = $this->idea('Une');
        $first->addTrial(new IdeaTrial($first, 'a', IdeaVerdict::Holds));
        $first->addTrial(new IdeaTrial($first, 'b', IdeaVerdict::Fails, variants: 4));
        $second = $this->idea('Deux');
        $second->addTrial(new IdeaTrial($second, 'c', IdeaVerdict::Holds));
        $this->idea('Jamais essayée');
        $this->save();

        $tally = $this->ideas->tally();

        $this->assertSame([3, 2, 3, 6, 2], [$tally->ideas, $tally->tried, $tally->trials, $tally->variants, $tally->holding]);
        $this->assertEqualsWithDelta(0.05 + 0.05 + 0.1855, $tally->byChance, 1e-4);
        $this->assertTrue($tally->beatsChance());
    }

    public function testNothingWrittenCountsNothing(): void
    {
        $tally = $this->ideas->tally();

        $this->assertSame([0, 0, 0, 0, 0, 0.0], [$tally->ideas, $tally->tried, $tally->trials, $tally->variants, $tally->holding, $tally->byChance]);
        $this->assertFalse($tally->beatsChance());
    }

    public function testAListIsSetInTheOrderTheyStand(): void
    {
        foreach (array_reverse(IdeaState::cases()) as $state) {
            $this->idea($state->value, $state);
        }
        $this->save();

        $ordered = $this->ideas->createQueryBuilder('idea')
            ->addSelect(IdeaRepository::DQL_STATE.' AS HIDDEN standing')
            ->orderBy('standing')
            ->getQuery()
            ->getResult();

        $this->assertSame(
            ['trying', 'to_try', 'waiting', 'kept', 'set_aside'],
            array_map(static fn (Idea $idea): string => $idea->getTitle(), $ordered)
        );
    }

    private function idea(
        string $title,
        IdeaState $state = IdeaState::ToTry
    ): Idea {
        $idea = (new Idea())->setTitle($title)->setState($state);
        $this->entityManager->persist($idea);

        return $idea;
    }

    private function save(): void
    {
        $this->entityManager->flush();
        $this->entityManager->clear();
    }

    /**
     * @param list<IdeaMatch> $matches
     *
     * @return list<string>
     */
    private function titles(array $matches): array
    {
        return array_map(static fn (IdeaMatch $match): string => $match->idea->getTitle(), $matches);
    }
}
