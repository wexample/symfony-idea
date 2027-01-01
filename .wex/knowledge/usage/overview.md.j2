# Ideas put to the test

Work that goes by trying things — a market rule, a page made faster, a text that sells better — is a loop: an idea, a trial, a conclusion for now, the next idea. `wexample/symfony-idea` keeps it: why each idea may hold, everything that was tried of it, what came out, and what is concluded for now. It knows nothing of what the ideas are about: the application extends its two entities with its own figures, and makes the pages.

It guards against two things:

- **trying the same thing twice**: the ideas are searched in one's own words before a trial, those set aside too;
- **trying until something passes**: every trial says how many variants it looked at, and the count of them all is set against what chance alone would have made hold.

## The two entities

Both are mapped superclasses: the tables are the application's.

```php
#[ORM\Entity(repositoryClass: IdeaRepository::class)]
#[ORM\Table(name: 'idea')]
class Idea extends AbstractIdea
{
    use IdeaTrialsTrait; // the list of its trials, which Doctrine lets no superclass hold
}

#[ORM\Entity]
#[ORM\Table(name: 'idea_trial')]
class IdeaTrial extends AbstractIdeaTrial
{
    // What this application measures.
    #[ORM\Column(type: Types::FLOAT, nullable: true)]
    private ?float $seconds;
}
```

```yaml
doctrine:
    orm:
        resolve_target_entities:
            Wexample\SymfonyIdea\Interface\IdeaInterface: App\Entity\Idea
            Wexample\SymfonyIdea\Interface\IdeaTrialInterface: App\Entity\IdeaTrial
```

Then generate and run a migration.

### An idea

Something written (`AbstractWritingEntity` of symfony-content): its title, and why it may hold as its body, in markdown. Those two are enough to write one down. Beside them:

- `state` (`IdeaState`): `ToTry`, `Trying`, `Waiting` — on what, `waitsFor`, kept while it waits only —, `Kept`, `SetAside`. One set aside stays, and may be reopened. What becomes of one that is kept — used, sold, published — is told by what was made of it, not by a state: said twice, it would end up said two ways;
- `source` (`IdeaSource`): the operator, an agent, a video, an article, a study; which one exactly in `sourceDetail` and `sourceUrl`;
- `parent`: the idea it was born of, never one born of it;
- the conclusion for now and its day: `conclude($words, $day)`. `isConclusionBehind()` when something was tried since;
- `dateReview`: the day to read it again; `isToReview()` once it has come.

### A trial

What was tried on a day, written once: nothing changes it, and something else tried is another trial. An idea still to try is `Trying` from its first trial on; any other state is somebody's word, which a trial leaves as it is.

```php
$idea->addTrial(new IdeaTrial(
    $idea,
    rule: 'Kept a minute',        // exact enough to be tried again as it was
    verdict: IdeaVerdict::Lead,   // Holds, Lead, Fails, Redo
    writtenBefore: false,         // was the rule written before its figures were looked at?
    variants: 4,                  // how many were looked at to get there
    chance: 3.7,                  // how likely chance does as well, in percent, when measured
));
$idea->conclude('Half as long, the menu stale once in a while');
```

`writtenBefore` and `variants` have no default: they are what the result is worth, and whoever writes a trial says them.

## What ideas are to one another

`parent` tells the idea one was born of. An application wanting more — one makes another better, two cannot both hold — has a third entity, each of its rows one relation between two ideas, its type, its date and the sentence that says why:

```php
#[ORM\Entity(repositoryClass: IdeaRelationRepository::class)]
#[ORM\Table(name: 'idea_relation')]
#[ORM\UniqueConstraint(columns: ['source_id', 'target_id', 'type'])]
class IdeaRelation extends AbstractIdeaRelation
{
    public static function getTypes(): array
    {
        return [...parent::getTypes(), ...PageRelationType::cases()];
    }
}
```

The types of the package hold whatever the ideas are about (`IdeaRelationType`): `improves` and `contradicts`. Those proper to an application are an enum of its own beside them:

```php
enum PageRelationType: string implements IdeaRelationTypeInterface
{
    case SameCache = 'same_cache'; // emptied, both are lost

    public function getInverse(): string
    {
        return $this->value;
    }
}
```

A relation is written once and read from both ideas, each type having a word for either end: `improves` is `improved_by` from the other one (`getInverse()`); `contradicts` and `same_cache` say the same from both. It is told by the words, and answers with them:

```php
$relation = IdeaRelation::told($menu, 'improved_by', $minute, 'The menu is never stale'); // $minute improves $menu
$relation->getWord($minute);  // 'improves'
$relation->getOther($minute); // $menu
IdeaRelation::getWords();     // ['improves', 'improved_by', 'contradicts', 'same_cache']
```

An idea tied to itself, or without saying why, is refused. `IdeaRelationRepositoryTrait` answers the rest:

- `findOf($idea)`: its relations, whichever end it is at;
- `findBetween($idea, $other, $type)`: the one already there, whichever way it was written — asked before writing one, as no constraint sees the same told the other way round;
- `findTied($idea, $type)`: the ideas a type ties to it, from each to the next however far.

None says that an idea proves another wrong: a trial does, with its figures.

## Finding what was already tried

```php
class IdeaRepository extends AbstractRepository
{
    use IdeaRepositoryTrait;
}

$ideaRepository->findSpeakingOf('résultats d\'entreprises'); // list<IdeaMatch>
```

All an idea says is read, and all its trials say (`getSearchedTexts()`, to which an application adds its own). Neither case, accents, plurals nor the little words of french and english count; the beginning of a word finds it. When no idea holds every word, those holding half of them come back, `IdeaMatch::isWhole()` telling them apart.

A list is ordered by where the ideas stand with `DQL_STATE`, on a query whose alias is `idea`, and by when each was last tried from `createLastTriedQueryBuilder()`: the last trial of each joined as `last`, its `last.day` and its `last.verdict` to sort on, null for one never tried.

## How much was tried

`$ideaRepository->tally()` answers an `IdeaTally`: how many ideas, trials and variants, how many trials hold, and how many would by chance alone.

A rule worth nothing still passes one time in twenty (`IdeaTally::ADMITTED_CHANCE`). A trial looking at four variants gives chance four goes: nearly one time in five, one of them passes. Summed over the trials, that is how many would hold were no idea worth anything. Variants close to one another give chance fewer goes than that: it is the most chance would do.

More than that is not yet a sign: one holding where half a one is expected happens nearly one time in two. `chanceOfAsMany()` says how likely chance alone makes as many hold, and `beatsChance()` whether that is under the same one in twenty.
