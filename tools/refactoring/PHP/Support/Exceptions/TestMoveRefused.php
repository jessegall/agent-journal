<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Support\Exceptions;

use RuntimeException;

/**
 * Why an architecture test stays where it is rather than move into its validator.
 */
final class TestMoveRefused extends RuntimeException
{
    /**
     * @return self
     */
    public static function noValidator(): self
    {
        return new self('it names no registered rule or tool to move into');
    }

    /**
     * @param  list<string>  $validators
     * @return self
     */
    public static function severalValidators(array $validators): self
    {
        $named = implode(', ', $validators);

        return new self("it names several registered rules or tools and none by its own name: {$named}");
    }

    /**
     * @param  string  $validator
     * @param  string  $method
     * @return self
     */
    public static function alreadyHolds(string $validator, string $method): self
    {
        return new self("{$validator} already holds {$method}()");
    }

    /**
     * @return self
     */
    public static function extendsNothing(): self
    {
        return new self('it extends no class, not the architecture test case');
    }

    /**
     * @param  string  $base
     * @return self
     */
    public static function wrongBase(string $base): self
    {
        return new self("it extends {$base}, not the architecture test case");
    }

    /**
     * @param  string  $member
     * @return self
     */
    public static function needsTestCase(string $member): self
    {
        return new self("it uses {$member}, which only an application test case has");
    }

    /**
     * @param  int  $line
     * @return self
     */
    public static function multiLineString(int $line): self
    {
        return new self("its string on line {$line} spans lines, which moving it would indent");
    }

    /**
     * @param  string  $short
     * @param  string  $class
     * @return self
     */
    public static function importClash(string $short, string $class): self
    {
        return new self("the validator already imports another {$short} than {$class}");
    }
}
