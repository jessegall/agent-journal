<?php

declare(strict_types=1);

namespace App\Engine\States\Exceptions;

use LogicException;

/**
 * A state the stack cannot keep: unknown by its name, or yielding what a state may not yield.
 */
final class StateRefused extends LogicException
{
    /**
     * Refuses a state built without a value it has no default for, or with a blank string for it.
     */
    public static function missingValue(string $class, string $name): self
    {
        return new self(
            "{$class} is built without its value {$name}, which it has no default for and may not be blank.",
        );
    }

    /**
     * Refuses a state name no domain registers.
     */
    public static function unknownType(string $name): self
    {
        return new self("No domain registers a state stored as {$name}.");
    }

    /**
     * Fails for a card that no run is named for.
     */
    public static function cardWithoutRun(): self
    {
        return new self('The rules for the next tool are written down for a run, and none was named.');
    }

    /**
     * Refuses to push a state that no running domain lists.
     */
    public static function unlisted(string $class): self
    {
        return new self(
            "{$class} is in no states: list of #[Registers], so it would never be called. Add it to its domain's list.",
        );
    }

    /**
     * Refuses a tool receiver that has not declared its rules.
     */
    public static function missingToolRules(string $class): self
    {
        return new self("{$class} must implement ToolRuleSource. Use HasNoToolRules when it only observes tools.");
    }

    /**
     * Fails for a domain that registers a second root state for one actor type.
     */
    public static function secondRoot(string $domain, string $actorType): self
    {
        return new self(
            "{$domain} registers two root states for {$actorType}: one domain has one root state per actor type.",
        );
    }

    /**
     * Fails for a state class without its State attribute.
     */
    public static function unnamed(string $class): self
    {
        return new self("{$class} has no StateType attribute to be stored under.");
    }

    /**
     * Fails for two states stored under one name.
     */
    public static function duplicateName(string $name, string $first, string $second): self
    {
        return new self("The state name {$name} is used by both {$first} and {$second}.");
    }

    /**
     * Fails for a state that names a key field it has no public string property for.
     */
    public static function badKeyField(string $class, string $field): self
    {
        return new self("{$class} keys its children by {$field}, which is no public string property of it.");
    }

    /**
     * Refuses a keyed child whose key field is blank.
     */
    public static function blankKey(string $class, string $field): self
    {
        return new self("{$class} was pushed with a blank {$field}, which keys it.");
    }

    /**
     * Refuses a state that yielded something a state may not yield.
     */
    public static function strangeYield(string $receiver, string $yielded): self
    {
        return new self(
            "{$receiver} yielded a {$yielded}; a state yields answers, context lines, states and commands.",
        );
    }
}
