<?php

namespace Wexample\SymfonyIdea\Tests\Integration;

use Closure;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Wexample\SymfonyIdea\Enum\IdeaRelationType;
use Wexample\SymfonyIdea\Enum\IdeaState;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\Idea;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\IdeaRelation;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Enum\PageRelationType;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Repository\IdeaRelationRepository;

/**
 * What ideas are to one another, as it is written and read from both ends.
 */
class IdeaRelationTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;

    private IdeaRelationRepository $relations;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
        $this->relations = self::getContainer()->get(IdeaRelationRepository::class);
    }

    public function testAnIdeaImprovesAnotherWhichIsImprovedByIt(): void
    {
        self::mockTime('2026-12-30 18:30:00');
        $menu = $this->idea('Cache the menu');
        $minute = $this->idea('Drop it after a minute');
        $this->save(new IdeaRelation($minute, IdeaRelationType::Improves, $menu, ' The menu is never stale '));

        [$relation] = $this->relations->findOf($menu);

        $this->assertSame([$minute, $menu], [$relation->getSource(), $relation->getTarget()]);
        $this->assertSame(['improved_by', 'improves'], [$relation->getWord($menu), $relation->getWord($minute)]);
        $this->assertSame([$minute, $menu], [$relation->getOther($menu), $relation->getOther($minute)]);
        $this->assertSame('The menu is never stale', $relation->getWhy());
        $this->assertSame('2026-12-30 18:30', $relation->getDateCreated()->format('Y-m-d H:i'));
    }

    public function testItIsToldByTheWordOfEitherEnd(): void
    {
        $menu = $this->idea('Cache the menu');
        $minute = $this->idea('Drop it after a minute');

        foreach ([[$minute, 'improves', $menu], [$menu, 'improved_by', $minute]] as [$idea, $word, $other]) {
            $relation = IdeaRelation::told($idea, $word, $other, 'Never stale');

            $this->assertSame([$minute, IdeaRelationType::Improves, $menu], [$relation->getSource(), $relation->getType(), $relation->getTarget()]);
        }
    }

    public function testAnApplicationAddsItsTypesToThePackages(): void
    {
        $menu = $this->idea('Cache the menu');
        $footer = $this->idea('Cache the footer');
        $this->save(IdeaRelation::told($menu, 'same_cache', $footer, 'Both are emptied together'));

        [$relation] = $this->relations->findOf($footer);

        $this->assertSame(PageRelationType::SameCache, $relation->getType());
        $this->assertSame(['same_cache', 'same_cache'], [$relation->getWord($menu), $relation->getWord($footer)]);
        $this->assertSame(['improves', 'improved_by', 'contradicts', 'same_cache'], IdeaRelation::getWords());
        $this->assertNull(IdeaRelation::findType('same_bet'));
    }

    /** @param Closure(Idea, Idea): mixed $written */
    #[DataProvider('provideRefused')]
    public function testItIsNotWritten(Closure $written): void
    {
        $this->expectException(InvalidArgumentException::class);

        $written($this->idea('Cache the menu'), $this->idea('Cache the footer'));
    }

    /** @return iterable<string, array{Closure(Idea, Idea): mixed}> */
    public static function provideRefused(): iterable
    {
        yield 'of an idea to itself' => [static fn (Idea $menu): IdeaRelation => IdeaRelation::told($menu, 'contradicts', $menu, 'It is stale')];
        yield 'without saying why' => [static fn (Idea $menu, Idea $footer): IdeaRelation => IdeaRelation::told($menu, 'contradicts', $footer, ' ')];
        yield 'of a type nobody knows' => [static fn (Idea $menu, Idea $footer): IdeaRelation => IdeaRelation::told($menu, 'invalidates', $footer, 'It is stale')];
        yield 'its why taken out' => [static fn (Idea $menu, Idea $footer): IdeaRelation => IdeaRelation::told($menu, 'contradicts', $footer, 'It is stale')->setWhy('')];
        yield 'read from a third' => [static fn (Idea $menu, Idea $footer): string => IdeaRelation::told($menu, 'contradicts', $footer, 'It is stale')->getWord(new Idea())];
    }

    public function testOneOfATypeIsFoundWhicheverWayItWasWritten(): void
    {
        $menu = $this->idea('Cache the menu');
        $footer = $this->idea('Cache the footer');
        $page = $this->idea('Cache the page');
        $same = IdeaRelation::told($menu, 'same_cache', $footer, 'Both are emptied together');
        $this->save($same, IdeaRelation::told($page, 'improves', $menu, 'It is asked once'));

        $this->assertSame($same, $this->relations->findBetween($menu, $footer, PageRelationType::SameCache));
        $this->assertSame($same, $this->relations->findBetween($footer, $menu, PageRelationType::SameCache));
        $this->assertNull($this->relations->findBetween($menu, $footer, IdeaRelationType::Improves));
        $this->assertNull($this->relations->findBetween($page, $footer, PageRelationType::SameCache));
        $this->assertNotNull($this->relations->findBetween($menu, $page, IdeaRelationType::Improves));
    }

    public function testTheSameTwiceIsRefusedByTheTable(): void
    {
        $menu = $this->idea('Cache the menu');
        $footer = $this->idea('Cache the footer');

        $this->expectException(UniqueConstraintViolationException::class);
        $this->save(
            IdeaRelation::told($menu, 'same_cache', $footer, 'Both are emptied together'),
            IdeaRelation::told($menu, 'same_cache', $footer, 'Said again'),
        );
    }

    public function testThoseOfAnIdeaAreReadTypeByType(): void
    {
        $menu = $this->idea('Cache the menu');
        $others = array_map($this->idea(...), ['Keep nothing', 'Drop it after a minute', 'Cache the footer', 'Cache the page', 'Cache nothing twice']);
        foreach (['contradicts', 'improved_by', 'same_cache', 'improves', 'improved_by'] as $at => $word) {
            self::mockTime(sprintf('2026-12-30 18:%02d:00', $at));
            $this->entityManager->persist(IdeaRelation::told($menu, $word, $others[$at], 'For a reason'));
        }
        $this->save(IdeaRelation::told($others[0], 'contradicts', $others[1], 'Of two others'));

        $this->assertSame(
            ['improves Cache the page', 'improved_by Drop it after a minute', 'improved_by Cache nothing twice', 'contradicts Keep nothing', 'same_cache Cache the footer'],
            array_map(static fn (IdeaRelation $relation): string => $relation->getWord($menu).' '.$relation->getOther($menu)->getTitle(), $this->relations->findOf($menu))
        );
        $this->assertSame([], $this->relations->findOf($this->idea('Never tied')));
    }

    public function testIdeasAreTiedFromEachToTheNextEachOnce(): void
    {
        [$a, $b, $c, $d, $e, $alone] = array_map($this->idea(...), ['a', 'b', 'c', 'd', 'e', 'alone']);
        $this->save(
            IdeaRelation::told($d, 'same_cache', $c, 'Written from the far end'),
            IdeaRelation::told($a, 'same_cache', $b, 'Near'),
            IdeaRelation::told($b, 'same_cache', $c, 'Next'),
            // A way back to where it starts.
            IdeaRelation::told($c, 'same_cache', $a, 'Round'),
            // Another type leads nowhere.
            IdeaRelation::told($d, 'contradicts', $e, 'Apart'),
        );
        $titles = fn (Idea $idea): array => array_map(static fn (Idea $tied): string => $tied->getTitle(), $this->relations->findTied($idea, PageRelationType::SameCache));

        $this->assertSame(['b', 'c', 'd'], $titles($a));
        $this->assertSame(['c', 'b', 'a'], $titles($d));
        $this->assertSame([], $titles($e));
        $this->assertSame([], $titles($alone));
    }

    public function testAnIdeaSetAsideKeepsWhatItIsTiedToAndOneDeletedDoesNot(): void
    {
        $menu = $this->idea('Cache the menu');
        $footer = $this->idea('Cache the footer');
        $this->save(IdeaRelation::told($menu, 'same_cache', $footer, 'Both are emptied together'));

        $menu->setState(IdeaState::SetAside);
        $this->save();
        $this->assertCount(1, $this->relations->findOf($footer));
        $this->assertSame(IdeaState::SetAside, $this->relations->findOf($footer)[0]->getOther($footer)->getState());

        $this->entityManager->getConnection()->executeStatement('PRAGMA foreign_keys = ON');
        $this->entityManager->remove($menu);
        $this->entityManager->flush();
        $this->entityManager->clear();
        $this->assertSame(0, $this->relations->count([]));
    }

    private function idea(string $title): Idea
    {
        $idea = (new Idea())->setTitle($title);
        $this->entityManager->persist($idea);

        return $idea;
    }

    private function save(IdeaRelation ...$relations): void
    {
        array_map($this->entityManager->persist(...), $relations);
        $this->entityManager->flush();
    }
}
