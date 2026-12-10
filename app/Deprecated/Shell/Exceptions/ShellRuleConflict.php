<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Exceptions;

use App\Agents\Dtos\AgentText;
use App\Deprecated\Shell\Data\ShellRule;
use LogicException;

/**
 * Two declared command rules cannot both hold; start-up stops and names both owners, since no priority, file order
 * or wildcard may decide between them.
 *
 * @deprecated
 */
final class ShellRuleConflict extends LogicException
{
    private function __construct(public readonly AgentText $reason)
    {
        parent::__construct($reason->key);
    }

    public static function sameId(ShellRule $first, ShellRule $second): self
    {
        return new self(AgentText::of('core.shell.rule_declared_twice', [
            'rule' => $first->id,
            'first' => $first->scope->name(),
            'second' => $second->scope->name(),
        ]));
    }

    public static function overlapping(ShellRule $first, ShellRule $second): self
    {
        return new self(AgentText::of('core.shell.rules_overlap', [
            'first' => $first->id,
            'first_scope' => $first->scope->name(),
            'second' => $second->id,
            'second_scope' => $second->scope->name(),
            'words' => implode(' ', [$first->program->family, ...$first->subcommands]),
        ]));
    }
}
