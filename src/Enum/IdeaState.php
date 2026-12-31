<?php

namespace Wexample\SymfonyIdea\Enum;

/**
 * Where an idea stands. What became of one that is kept — used, on trial with
 * real money, published — is told by what was made of it, never here: said
 * twice, it would end up said two ways.
 */
enum IdeaState: string
{
    /** Written down, still to be tried. */
    case ToTry = 'to_try';

    case Trying = 'trying';

    /** Held up by something, which it says (`AbstractIdea::getWaitsFor()`). */
    case Waiting = 'waiting';

    /** Good enough to be used. */
    case Kept = 'kept';

    /** Given up, and still there to be read before it is tried again; it may be reopened. */
    case SetAside = 'set_aside';
}
