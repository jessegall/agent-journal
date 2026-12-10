<?php

declare(strict_types=1);

namespace App\Deprecated\Bus\Contracts;

use App\Deprecated\Shell\Data\ShellRule;

/**
 * A domain or module that declares how its own programs behave. Its rules wait for review before they classify.
 *
 * @deprecated
 */
interface CommandRuleProvider
{
    /**
     * @return list<ShellRule>
     */
    public function commandRules(): array;
}
