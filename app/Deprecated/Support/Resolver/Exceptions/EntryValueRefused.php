<?php

declare(strict_types=1);

namespace App\Deprecated\Support\Resolver\Exceptions;

use LogicException;

/**
 * A scope asked the running entry for a value it does not hold, or a declaration names a path no entry can hold.
 *
 * @deprecated
 */
final class EntryValueRefused extends LogicException
{
    public static function missing(string $path, string $word): self
    {
        return new self("The entry holds no {$word} of {$path}.");
    }

    public static function unknownWord(string $path, string $word): self
    {
        return new self("The path {$path} names {$word}, which its entry does not declare.");
    }

    public static function noProject(): self
    {
        return new self('The entry works in no project.');
    }

    public static function noPage(): self
    {
        return new self('The entry asks for no page of records.');
    }

    public static function sourceOfOtherTarget(string $scope, string $target): self
    {
        return new self(class_basename($scope).' cannot take its value from '.class_basename($target).'.');
    }

    public static function unusableValue(string $wanted, string $given): self
    {
        return new self("A scope wanted {$wanted} from its source, which gave {$given}.");
    }

    public static function notOneSourceRecord(string $target, int $count): self
    {
        $records = $count === 0 ? 'no record' : 'several records';

        return new self(class_basename($target)." gave {$records} as a scope's source, which takes exactly one.");
    }
}
