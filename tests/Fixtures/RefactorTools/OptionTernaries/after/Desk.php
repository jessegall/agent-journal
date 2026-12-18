<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionTernaries;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Options\Option;

/**
 * A desk that picks a Some or a None with a ternary.
 */
final class Desk
{
    private string $owner = 'Ada';

    public function fill(bool $isLocal, string|null $note): void
    {
        $owner = Option::when($isLocal, $this->owner);
        $kept = Option::fromValue($note);
        $left = Option::fromValue($note);
        $guest = Option::when(!$isLocal, 'guest');
        $own = Option::when($note === 'own', fn() => $this->label());
        $drawer = $isLocal ? new Some('left') : new Some('right');
    }

    private function label(): string
    {
        return $this->owner;
    }
}
