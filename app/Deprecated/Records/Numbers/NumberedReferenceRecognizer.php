<?php

declare(strict_types=1);

namespace App\Deprecated\Records\Numbers;

use App\Deprecated\Records\Contracts\ReferenceRecognizer;
use App\Deprecated\Records\Dtos\RecognizedReference;
use App\Deprecated\Search\Dtos\SearchText;

/**
 * Recognizes a whole input that is a numbered record's reference as the journal writes it, such as task 2241 or
 * In any case. It reads nothing; a bare number gets the hint to type the reference in full.
 *
 * @deprecated
 */
abstract readonly class NumberedReferenceRecognizer implements ReferenceRecognizer
{
    private const string NUMBER_PATTERN = '[1-9][0-9]{0,9}';

    /**
     * The word the journal writes before the number, such as task.
     */
    abstract protected function word(): string;

    public function recognize(string $input): RecognizedReference|null
    {
        $pattern = '/^'.preg_quote($this->word(), '/').' ('.self::NUMBER_PATTERN.')$/';

        $matched = preg_match($pattern, SearchText::fold(trim($input)), $match) === 1;

        if (! $matched) {
            return null;
        }

        $number = (int) $match[1];

        return new RecognizedReference($number, "{$this->word()} {$number}");
    }

    public function hint(string $input): string|null
    {
        $trimmed = trim($input);

        if ($this->isRecordNumber($trimmed)) {
            return null;
        }

        return "Type {$this->word()} {$trimmed}";
    }

    private function isRecordNumber(string $trimmed): bool
    {
        return preg_match('/^'.self::NUMBER_PATTERN.'$/', $trimmed) !== 1;
    }
}
