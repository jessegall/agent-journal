<?php

declare(strict_types=1);

namespace Tests\Fixtures\NamedSteps;

use PhpOption\None;
use PhpOption\Option;
use PhpOption\Some;

function nullableTernary(string|null $value): Option
{
    return $value === null ? None::create() : Some::create($value);
}

function nullableReturn(string|null $value, bool $isAllowed): Option
{
    if ($value !== null && $isAllowed) {
        return new Some($value);
    }

    return None::create();
}

function nullableGuard(string|null $value): Option
{
    if (null === $value) {
        return None::create();
    }

    return Some::create($value);
}

function mappedValue(string|null $value): Option
{
    return $value === null ? None::create() : Some::create(strtolower($value));
}
