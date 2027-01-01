<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\HoistArguments;

/**
 * A class whose arguments are named after the parameter they fill: one whose parameter says nothing and one whose
 * parameter's name is taken stay, and one with a free name moves.
 */
final class Notices
{
    public function shout(object $draft, string $fallback): void
    {
        $this->post($draft
            ->orElse($fallback));
    }

    public function limit(int $most, object $cups): void
    {
        $this->cap($cups
            ->max('size'));
    }

    public function trim(object $cups): void
    {
        $most = $cups
            ->max('size');
        $this->cap($most);
    }

    private function post(string $value): void {}

    private function cap(int $most): void {}
}
