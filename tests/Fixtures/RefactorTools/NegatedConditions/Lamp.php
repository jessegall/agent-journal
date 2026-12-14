<?php

declare(strict_types=1);

namespace Tests\Fixtures\RefactorTools\NegatedConditions;

final class Lamp
{
    public function isDim(int $watts, int $limit): bool
    {
        return ! ($watts >= $limit);
    }

    public function isUnlit(Shade $shade, Shade $before, bool $isPlugged): bool
    {
        if (! ($shade->is(Shade::Bright) && $before->isNot(Shade::Bright))) {
            return true;
        }

        return ! ($isPlugged || $shade->isOneOf(Shade::Dark, Shade::Dim));
    }

    public function isNamed(string|null $name): bool
    {
        return ! ($name === null || ! $this->isValid($name));
    }

    public function isValid(string $name): bool
    {
        return $name !== '';
    }
}
