<?php

declare(strict_types=1);

namespace Tests\Fixtures\OptionTernaries;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;

/**
 * A desk that picks a Some or a None with a ternary.
 */
final class Desk
{
    /**
     * The lamp on the desk, if it has one.
     *
     * @return Option<string>
     */
    public function lamp(bool $hasLamp): Option
    {
        $lamp = $hasLamp ? new Some('lamp') : new None();

        return $lamp;
    }

    /**
     * @return Option<string>
     */
    public function note(string|null $note): Option
    {
        $kept = $note === null ? None::create() : Some::create($note);

        return $kept;
    }

    /**
     * @return Option<string>
     */
    public function drawer(bool $isLeft): Option
    {
        $drawer = $isLeft ? new Some('left') : new Some('right');

        return $drawer;
    }

    /**
     * @return Option<string>
     */
    public function shelf(bool $isEmpty): Option
    {
        $shelf = $isEmpty ? new None() : $this->lamp(true);

        return $shelf;
    }

    /**
     * @return Option<string>
     */
    public function label(object $lamp): Option
    {
        $label = $lamp instanceof self ? new Some($lamp->name()) : new None();

        return $label;
    }

    private function name(): string
    {
        return 'desk';
    }
}
