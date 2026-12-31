<?php

namespace Wexample\SymfonyIdea\Tests\Integration;

use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use InvalidArgumentException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Clock\Test\ClockSensitiveTrait;
use Wexample\SymfonyIdea\Enum\IdeaState;
use Wexample\SymfonyIdea\Enum\IdeaVerdict;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\Idea;
use Wexample\SymfonyIdea\Tests\Fixtures\App\Entity\IdeaTrial;

/**
 * An idea as it is written, tried and concluded, on 30 December 2026.
 */
class IdeaTest extends KernelTestCase
{
    use ClockSensitiveTrait;

    private EntityManagerInterface $entityManager;

    protected function setUp(): void
    {
        self::bootKernel();
        self::mockTime('2026-12-30 18:30:00');

        $this->entityManager = self::getContainer()->get('doctrine')->getManager();
        (new SchemaTool($this->entityManager))->createSchema($this->entityManager->getMetadataFactory()->getAllMetadata());
    }

    public function testAnIdeaIsWrittenInTwoFields(): void
    {
        $idea = $this->reload($this->idea('Cache the menu'));

        $this->assertSame(IdeaState::ToTry, $idea->getState());
        $this->assertFalse($idea->isTried());
        $this->assertNull($idea->getLastTrial());
        $this->assertNull($idea->getConclusion());
        $this->assertFalse($idea->isConclusionBehind());
    }

    public function testASecondTrialLeavesTheFirstAsItWasAndChangesTheConclusion(): void
    {
        $idea = $this->idea('Cache the menu');
        $idea->addTrial(new IdeaTrial($idea, 'Kept a minute', IdeaVerdict::Holds, day: new DateTimeImmutable('2026-12-01'), seconds: 0.4));
        $idea->conclude('Half as long', new DateTimeImmutable('2026-12-01'));
        $idea = $this->reload($idea);

        $idea->addTrial(new IdeaTrial($idea, 'Kept an hour', IdeaVerdict::Fails, writtenBefore: false, variants: 3));
        $this->assertTrue($idea->isConclusionBehind());

        $idea->conclude('The menu is stale: a minute, no more');
        $idea = $this->reload($idea);

        [$first, $second] = $idea->getTrials()->toArray();
        $this->assertSame(['Kept a minute', IdeaVerdict::Holds, 0.4], [$first->getRule(), $first->getVerdict(), $first->getSeconds()]);
        $this->assertSame(['Kept an hour', '2026-12-30'], [$second->getRule(), $second->getDay()->format('Y-m-d')]);
        $this->assertSame('The menu is stale: a minute, no more', $idea->getConclusion());
        $this->assertSame('2026-12-30', $idea->getDateConcluded()->format('Y-m-d'));
        $this->assertFalse($idea->isConclusionBehind());
        $this->assertSame(4, $idea->countVariants());
    }

    public function testAnIdeaToTryIsBeingTriedFromItsFirstTrialOn(): void
    {
        $idea = $this->idea('Cache the menu');
        $idea->addTrial(new IdeaTrial($idea, 'Kept a minute'));
        $this->assertSame(IdeaState::Trying, $idea->getState());

        // Any other state is somebody's word, which a trial does not change.
        $idea->setState(IdeaState::SetAside);
        $idea->addTrial(new IdeaTrial($idea, 'Kept an hour'));
        $this->assertSame(IdeaState::SetAside, $idea->getState());
    }

    public function testItsLastTrialIsTheLatestByItsDay(): void
    {
        $idea = $this->idea('Cache the menu');
        $idea->addTrial(new IdeaTrial($idea, 'Lately'));
        $idea->addTrial(new IdeaTrial($idea, 'Remembered afterwards', day: new DateTimeImmutable('2025-06-01')));

        $this->assertSame('Lately', $idea->getLastTrial()->getRule());
        $this->assertSame('Remembered afterwards', $this->reload($idea)->getTrials()->first()->getRule());
    }

    public function testAConclusionIsDatedAnewWhenItChangesOnly(): void
    {
        $idea = $this->idea('Cache the menu')->conclude('Half as long', new DateTimeImmutable('2026-12-01'));

        $idea->setConclusion('Half as long');
        $this->assertSame('2026-12-01', $idea->getDateConcluded()->format('Y-m-d'));

        // Said again on a day told: still true that day.
        $idea->conclude('Half as long', new DateTimeImmutable('2026-12-20'));
        $this->assertSame('2026-12-20', $idea->getDateConcluded()->format('Y-m-d'));

        $idea->setConclusion('A third');
        $this->assertSame('2026-12-30', $idea->getDateConcluded()->format('Y-m-d'));

        $idea->setConclusion(' ');
        $this->assertNull($idea->getConclusion());
        $this->assertNull($idea->getDateConcluded());
    }

    public function testOnlyAnIdeaThatWaitsSaysWhatItWaitsFor(): void
    {
        $idea = $this->idea('Cache the menu')->setWaitsFor('The new server');
        $this->assertNull($idea->getWaitsFor());

        $idea->setState(IdeaState::Waiting)->setWaitsFor('The new server');
        $this->assertSame('The new server', $idea->getWaitsFor());

        $idea->setState(IdeaState::SetAside);
        $this->assertNull($idea->getWaitsFor());

        // Set aside, and taken up again.
        $this->assertSame(IdeaState::Trying, $idea->setState(IdeaState::Trying)->getState());
    }

    public function testAnIdeaIsBornOfAnotherNeverOfItself(): void
    {
        $first = $this->idea('Cache the menu');
        $second = $this->idea('Cache the footer')->setParent($first);
        $third = $this->idea('Cache the page')->setParent($second);
        $this->entityManager->flush();

        $this->assertNull($first->setParent($first)->getParent());
        $this->assertNull($first->setParent($third)->getParent());
        $this->assertTrue($first->isAncestorOf($third));
        $this->assertFalse($third->isAncestorOf($first));
        $this->assertTrue($first->getId()->equals($this->reload($second)->getParent()->getId()));
    }

    public function testItIsToBeReadAgainFromItsDayOn(): void
    {
        $idea = $this->idea('Cache the menu')->setDateReview(new DateTimeImmutable('2027-01-15'));
        $this->assertFalse($idea->isToReview());

        self::mockTime('2027-01-15 07:00:00');
        $this->assertTrue($idea->isToReview());
        $this->assertFalse($idea->setDateReview(null)->isToReview());
    }

    public function testATrialSaysItsRuleAndHowManyVariants(): void
    {
        $idea = $this->idea('Cache the menu');

        foreach ([['', 1], ['Kept a minute', 0]] as [$rule, $variants]) {
            try {
                new IdeaTrial($idea, $rule, variants: $variants);
                $this->fail('A trial was written without '.('' === $rule ? 'its rule' : 'a variant'));
            } catch (InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testATrialIsAddedToItsOwnIdea(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->idea('Cache the menu')->addTrial(new IdeaTrial($this->idea('Cache the footer'), 'Kept a minute'));
    }

    private function idea(string $title): Idea
    {
        $idea = (new Idea())->setTitle($title);
        $this->entityManager->persist($idea);

        return $idea;
    }

    /** Saved, forgotten and read again. */
    private function reload(Idea $idea): Idea
    {
        $this->entityManager->flush();
        $this->entityManager->clear();

        return $this->entityManager->find(Idea::class, $idea->getId());
    }
}
