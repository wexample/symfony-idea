<?php

namespace Wexample\SymfonyIdea\Enum;

/**
 * What one trial says of its idea.
 */
enum IdeaVerdict: string
{
    case Holds = 'holds';

    /** Promising, and not proven. */
    case Lead = 'lead';

    case Fails = 'fails';

    /** Says nothing either way: badly made, or on too little. */
    case Redo = 'redo';
}
