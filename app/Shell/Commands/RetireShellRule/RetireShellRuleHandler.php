<?php

declare(strict_types=1);

namespace App\Shell\Commands\RetireShellRule;

use App\Bus\Concerns\InteractsWithBus;
use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Events\RuleRetired;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\Attributes\Bind;
use App\Support\Resolver\Attributes\Lock;
use Generator;

final readonly class RetireShellRuleHandler implements CommandHandler
{
    use InteractsWithBus;

    /**
     * @param  ClassificationRuleResolver<ClassificationRule>  $rule
     */
    public function __construct(

        // ----------[ Resolvers ]----------

        #[Bind('classificationRuleId'), Lock]
        private ClassificationRuleResolver $rule,

    ) {}

    /**
     * @return Generator<int, AfterCommit, null, ClassificationRule>
     *
     * @throws ClassificationRuleRefused
     */
    public function handle(RetireShellRuleCommand $command): Generator
    {
        $rule = $this->rule->resolve();

        $reason = $command->reason;

        $rule->retire($command->expectedRevision, $reason);

        $retired = RuleRetired::forRule($rule, $reason);

        yield $this->afterCommit($retired);

        return $rule;
    }
}
