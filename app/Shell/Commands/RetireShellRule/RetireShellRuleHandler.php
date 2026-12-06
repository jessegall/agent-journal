<?php

declare(strict_types=1);

namespace App\Shell\Commands\RetireShellRule;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Events\RuleRetired;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Support\Resolver\Attributes\Resolver;
use Generator;

final readonly class RetireShellRuleHandler implements CommandHandler
{
    public function __construct(#[Resolver]
        private ClassificationRuleResolver $classificationRuleResolver) {}

    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws ClassificationRuleRefused
     */
    public function handle(RetireShellRuleCommand $command): Generator
    {
        $rule = $this->classificationRuleResolver->ofId($command->classificationRuleId)->locked()->one()->resolve();

        $rule->retire($command->expectedRevision, $command->reason);
        $retired = RuleRetired::forRule($rule, $command->reason);

        yield $retired->afterCommit();

        return $rule->getKey();
    }
}
