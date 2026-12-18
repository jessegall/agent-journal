<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\BlankStrings;

use App\Engine\Options\Option;
use App\Engine\Options\None;
/**
 * A cabinet whose blank strings the tool leaves for a hand fix: a class that may be extended, a text read outside a
 * check, a call that gives a text that may be blank, a property and a text built up from a blank string.
 */
class Cabinet
{
    private string $owner = '';

    public function title(string $suffix = ''): string
    {
        return "Cabinet{$suffix}";
    }

    public function line(): string
    {
        return $this->bullet().$this->tagged(Option::fromValue($this->owner));
    }

    private function bullet(string $text = ''): string
    {
        return "- {$text}";
    }

    /**
     * @param  Option<string>  $tag
     */
    private function tagged(Option $tag = new None()): string
    {
        return $tag->isEmpty() ? 'untagged' : 'tagged';
    }

    public function listed(array $parts): string
    {
        $textPieces = [];

        foreach ($parts as $part) {
            $textPieces[] = $part;
        }
        $text = implode($textPieces);

        return $text;
    }
}
