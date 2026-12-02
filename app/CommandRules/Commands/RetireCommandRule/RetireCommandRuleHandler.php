<?php

declare(strict_types=1);

namespace App\CommandRules\Commands\RetireCommandRule;

use App\Bus\Answers\AfterCommit;
use App\Bus\Contracts\CommandHandler;
use App\CommandRules\Exceptions\ClassificationRuleRefused;
use App\CommandRules\Models\ClassificationRule;
use App\Processes\Events\RuleRetired;
use Generator;

final readonly class RetireCommandRuleHandler implements CommandHandler
{
    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws ClassificationRuleRefused
     */
    public function handle(RetireCommandRuleCommand $command): Generator
    {
        $rule = ClassificationRule::query()
            ->whereKey($command->classificationRuleId)
            ->lockForUpdate()
            ->sole();

        $rule->retire($command->expectedRevision, $command->reason);
        $retired = RuleRetired::forRule($rule, $command->reason);

        yield new AfterCommit($retired);

        return $rule->getKey();
    }
}
