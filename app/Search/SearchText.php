<?php

declare(strict_types=1);

namespace App\Search;

use App\Search\Exceptions\SearchValueInvalid;

/**
 * The rule every text a search result shows keeps: it is filled and fits its character limit.
 */
final class SearchText
{
    /**
     * @throws SearchValueInvalid
     */
    public static function assertFilledWithin(string $text, string $field, int $characterLimit): void
    {
        if (trim($text) === '') {
            throw SearchValueInvalid::blank($field);
        }

        self::assertWithin($text, $field, $characterLimit);
    }

    /**
     * @throws SearchValueInvalid
     */
    public static function assertWithin(string $text, string $field, int $characterLimit): void
    {
        if (mb_strlen($text) > $characterLimit) {
            throw SearchValueInvalid::tooLong($field, $characterLimit);
        }
    }
}
