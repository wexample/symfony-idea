<?php

namespace Wexample\SymfonyIdea\Interface;

use Wexample\SymfonyIdea\Enum\IdeaState;

/**
 * An idea, as what points at one names it — a trial, an idea born of it —:
 * the application's own entity (an AbstractIdea with the IdeaTrialsTrait),
 * which it maps this interface to (`doctrine.orm.resolve_target_entities`).
 */
interface IdeaInterface
{
    public function getTitle(): ?string;

    public function getState(): IdeaState;

    public function getParent(): ?self;
}
