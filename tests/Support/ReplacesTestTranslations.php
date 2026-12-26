<?php

declare(strict_types=1);

namespace Tests\Support;

use Illuminate\Support\Facades\Lang;

/**
 * Substitutes the text of selected translations so a test can assert their values without depending on copy.
 */
trait ReplacesTestTranslations
{
    /**
     * Replaces the given lines using the domain loader's exact keys, including flat keys with dots.
     *
     * @param  array<string, string>  $lines
     */
    private function replaceTranslations(string $group, array $lines): void
    {
        $locale = Lang::getLocale();
        $original = Lang::getLoader()->load($locale, $group);
        $replaced = array_replace($original, $lines);

        Lang::setLoaded(['*' => [$group => [$locale => $replaced]]]);
    }
}
