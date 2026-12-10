<?php

declare(strict_types=1);

namespace App\Deprecated\Shell\Commands\RetireShellRule;

use App\Deprecated\Bus\Concerns\InteractsWithBus;
use App\Deprecated\Bus\Contracts\CommandHandler;
use App\Deprecated\Bus\Results\AfterCommit;
use App\Deprecated\Resolvers\Shell\ClassificationRuleResolver;
use App\Deprecated\Shell\Events\RuleRetired;
use App\Deprecated\Shell\Exceptions\ClassificationRuleRefused;
use App\Deprecated\Shell\Models\ClassificationRule;
use App\Deprecated\Support\Resolver\Attributes\Lock;
use Generator;
use App\Deprecated\Shell\Commands\RetireShellRule\RetireShellRuleCommand;

/**
 * @deprecated
 */
final readonly class RetireShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ClassificationRuleResolver<ClassificationRule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Lock]
        private ClassificationRuleResolver $rule,

    ) {}

    /**
     * @return Generator<int, AfterCommit, null, ClassificationRule>
     *
     * @throws ClassificationRuleRefused
     */
    public function handle(RetireShellRuleCommand $command): Generator
    {
        $rule = $this->rule->byId($command->classificationRuleId)->resolve();

        $reason = $command->reason;

        $rule->retire($command->expectedRevision, $reason);

        $retired = RuleRetired::forRule($rule, $reason);

        yield $this->afterCommit($retired);

        return $rule;
    }
}
