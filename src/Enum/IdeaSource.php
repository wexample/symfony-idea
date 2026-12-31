<?php

namespace Wexample\SymfonyIdea\Enum;

/**
 * Who, or what kind of thing, an idea came from; which one exactly is said
 * beside (`AbstractIdea::getSourceDetail()`, `getSourceUrl()`).
 */
enum IdeaSource: string
{
    case Operator = 'operator';

    case Agent = 'agent';

    case Video = 'video';

    case Article = 'article';

    case Study = 'study';
}
