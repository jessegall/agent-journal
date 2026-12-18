<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\OptionTernaries;

use App\Engine\Options\None;
use App\Engine\Options\Some;

/**
 * A desk that picks a Some or a None with a ternary.
 */
final class Desk
{
    private string $owner = 'Ada';

    public function fill(bool $isLocal, string|null $note): void
    {
        $owner = $isLocal ? new Some($this->owner) : new None();
        $kept = $note !== null ? new Some($note) : new None();
        $left = null === $note ? None::create() : Some::create($note);
        $guest = $isLocal ? new None() : new Some('guest');
        $own = $note === 'own' ? new Some($this->label()) : new None();
        $drawer = $isLocal ? new Some('left') : new Some('right');
    }

    private function label(): string
    {
        return $this->owner;
    }
}
