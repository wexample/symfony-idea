<?php

namespace Wexample\SymfonyIdea\Entity\Traits;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\Mapping as ORM;
use InvalidArgumentException;
use Wexample\SymfonyIdea\Enum\IdeaState;
use Wexample\SymfonyIdea\Interface\IdeaTrialInterface;

/**
 * An idea's trials, in the application's own idea: a list kept from the other
 * side (AbstractIdeaTrial), which Doctrine does not let a mapped superclass —
 * AbstractIdea — hold.
 */
trait IdeaTrialsTrait
{
    /** @var Collection<int, IdeaTrialInterface> What was tried of it, the oldest first. */
    #[ORM\OneToMany(targetEntity: IdeaTrialInterface::class, mappedBy: 'idea', cascade: ['persist'])]
    #[ORM\OrderBy(['day' => 'ASC', 'dateCreated' => 'ASC', 'id' => 'ASC'])]
    protected Collection $trials;

    protected function initializeTrials(): void
    {
        $this->trials = new ArrayCollection();
    }

    /** @return Collection<int, IdeaTrialInterface> */
    public function getTrials(): Collection
    {
        return $this->trials;
    }

    /** One more, saved with the idea; none is ever taken out. An idea to try is being tried from then on. */
    public function addTrial(IdeaTrialInterface $trial): static
    {
        if ($trial->getIdea() !== $this) {
            throw new InvalidArgumentException('A trial is one of the idea it was written of.');
        }

        if (! $this->trials->contains($trial)) {
            $this->trials->add($trial);

            if (IdeaState::ToTry === $this->getState()) {
                $this->setState(IdeaState::Trying);
            }
        }

        return $this;
    }
}
