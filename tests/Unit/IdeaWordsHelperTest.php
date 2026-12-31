<?php

namespace Wexample\SymfonyIdea\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Wexample\SymfonyIdea\Helper\IdeaWordsHelper;

class IdeaWordsHelperTest extends TestCase
{
    public function testATextIsReadByItsWordsAlone(): void
    {
        $this->assertSame(
            ['les', 'resultats', 'entreprises', 'apres', 'la', 'cloture', 's&p', '500'],
            IdeaWordsHelper::split('Les résultats d’entreprises, après la clôture (S&P 500) : les résultats.')
        );
        $this->assertSame([], IdeaWordsHelper::split(' — ! '));
    }

    public function testTheLittleWordsAreNotLookedFor(): void
    {
        $this->assertSame(['resultats', 'entreprises'], IdeaWordsHelper::sought('les résultats des entreprises'));
        // Gold, in french, and not the english word.
        $this->assertSame(['or'], IdeaWordsHelper::sought('l’or'));
        $this->assertSame(['les', 'des'], IdeaWordsHelper::sought('les des'));
    }

    public function testCaseAccentsAndPluralsDoNotCount(): void
    {
        $text = 'Le RÉSULTAT d’une entreprise fait bouger son cours';

        $this->assertSame(2, IdeaWordsHelper::countHeld(IdeaWordsHelper::sought('résultats d\'entreprises'), $text));
        $this->assertSame(1, IdeaWordsHelper::countHeld(IdeaWordsHelper::sought('cours'), $text));
    }

    public function testTheBeginningOfAWordFindsItOnceLongEnough(): void
    {
        $text = 'Corrélation du dollar, dans l’ordre';

        $this->assertSame(1, IdeaWordsHelper::countHeld(['corr'], $text));
        $this->assertSame(1, IdeaWordsHelper::countHeld(['dol'], $text));
        // Two letters are a word of their own, never the beginning of another.
        $this->assertSame(0, IdeaWordsHelper::countHeld(['or'], $text));
        $this->assertSame(0, IdeaWordsHelper::countHeld(['ollar'], $text));
    }
}
