<?php

namespace Wexample\SymfonyIdea\Helper;

use function Symfony\Component\String\u;

/**
 * The words an idea is found by: whoever is about to try something asks in
 * their own words, and must find what was tried in others' — so neither case,
 * accents, plurals nor the little words count.
 */
class IdeaWordsHelper
{
    /** From how many letters on the beginning of a word finds it. */
    public const int PREFIX_FROM = 3;

    /** Words any text holds, in french and in english; « or » is not one, being gold. */
    private const array LITTLE_WORDS = [
        'au', 'aux', 'avec', 'ce', 'ces', 'cette', 'dans', 'de', 'des', 'du', 'elle', 'en', 'est', 'et', 'il', 'la',
        'le', 'les', 'leur', 'leurs', 'mais', 'ne', 'on', 'ou', 'par', 'pas', 'pour', 'quand', 'que', 'qui', 'sa',
        'se', 'ses', 'si', 'son', 'sont', 'sur', 'un', 'une',
        'an', 'and', 'are', 'as', 'at', 'be', 'by', 'for', 'from', 'in', 'is', 'it', 'its', 'of', 'that', 'the',
        'this', 'to', 'when', 'with',
    ];

    /**
     * The words of a text, lowered and without accents, each once: what is
     * between spaces, apostrophes and punctuation, letters alone left out.
     *
     * @return list<string>
     */
    public static function split(string $text): array
    {
        $words = preg_split('/[^a-z0-9&]+/', u($text)->ascii()->lower()->toString(), flags: PREG_SPLIT_NO_EMPTY) ?: [];

        return array_values(array_unique(array_filter($words, static fn (string $word): bool => strlen($word) > 1)));
    }

    /**
     * Those worth looking for in what is asked; every one when it is made of
     * little words alone.
     *
     * @return list<string>
     */
    public static function sought(string $asked): array
    {
        $words = self::split($asked);

        return array_values(array_diff($words, self::LITTLE_WORDS)) ?: $words;
    }

    /**
     * How many of the words sought a text holds.
     *
     * @param list<string> $sought
     */
    public static function countHeld(
        array $sought,
        string $text
    ): int {
        $words = self::split($text);

        return count(array_filter(
            $sought,
            static fn (string $one): bool => array_any($words, static fn (string $word): bool => self::isSame($one, $word))
        ));
    }

    /** The same word, one of them in the plural, or one begun by what is sought. */
    private static function isSame(
        string $sought,
        string $word
    ): bool {
        return self::singular($word) === self::singular($sought)
            || (strlen($sought) >= self::PREFIX_FROM && str_starts_with($word, $sought));
    }

    private static function singular(string $word): string
    {
        return strlen($word) > self::PREFIX_FROM ? rtrim($word, 'sx') : $word;
    }
}
