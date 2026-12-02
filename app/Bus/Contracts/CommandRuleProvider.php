<?php

declare(strict_types=1);

namespace App\Bus\Contracts;

use App\CommandRules\Data\CommandRule;

/**
 * A domain or module that declares how its own programs behave. Its rules wait for review before they classify.
 */
interface CommandRuleProvider
{
    /**
     * @return list<CommandRule>
     */
    public function commandRules(): array;
}
