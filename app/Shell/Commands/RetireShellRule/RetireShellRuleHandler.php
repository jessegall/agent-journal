<?php

declare(strict_types=1);

namespace App\Shell\Commands\RetireShellRule;

use App\Bus\Contracts\CommandHandler;
use App\Bus\Results\AfterCommit;
use App\Resolvers\Shell\ClassificationRuleResolver;
use App\Shell\Events\RuleRetired;
use App\Shell\Exceptions\ClassificationRuleRefused;
use App\Shell\Models\ClassificationRule;
use App\Support\Resolver\Attributes\Locked;
use App\Support\Resolver\Attributes\Scoped;
use App\Support\Resolver\Contracts\RecordResolver;
use App\Support\Resolver\Scopes\EntryValue;
use App\Support\Resolver\Scopes\IdScope;
use Generator;

final readonly class RetireShellRuleHandler implements CommandHandler
{
    /**
     * @param  ClassificationRuleResolver<mixed> & RecordResolver<ClassificationRule>  $classificationRule
     */
    public function __construct(
        #[Locked]
        #[Scoped([new IdScope(new EntryValue('command.classificationRuleId'))])]
        private ClassificationRuleResolver&RecordResolver $classificationRule
    ) {}

    /**
     * @return Generator<int, AfterCommit, null, string>
     *
     * @throws ClassificationRuleRefused
     */
    public function handle(RetireShellRuleCommand $command): Generator
    {
        $rule = $this->classificationRule->resolve();

        $rule->retire($command->expectedRevision, $command->reason);
        $retired = RuleRetired::forRule($rule, $command->reason);

        yield $retired->afterCommit();

        return $rule->getKey();
    }
}
