<?php

namespace Wexample\SymfonyIdea\Interface;

use DateTimeImmutable;
use Wexample\SymfonyIdea\Enum\IdeaVerdict;

/**
 * A trial, as its idea holds it: the application's own entity (an
 * AbstractIdeaTrial), which it maps this interface to
 * (`doctrine.orm.resolve_target_entities`).
 */
interface IdeaTrialInterface
{
    public function getIdea(): IdeaInterface;

    public function getDay(): DateTimeImmutable;

    public function getVariants(): int;

    public function getVerdict(): IdeaVerdict;

    /** @return list<string|null> what its idea is found by, of what was tried */
    public function getSearchedTexts(): array;
}
