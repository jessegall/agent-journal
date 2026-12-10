<?php

declare(strict_types=1);

namespace Tests\Fixtures\Skills\Writing;

use App\Deprecated\Bus\JournalCommandDispatcher;
use App\Deprecated\Records\Commands\InstallNumbers\InstallNumbersCommand;
use App\Deprecated\Skills\Contracts\SkillConditionEvaluator;
use App\Deprecated\Skills\Data\SkillRecipient;
use App\Deprecated\Skills\Dtos\ConditionResult;
use Spatie\LaravelData\Data;

/**
 * A condition evaluator that tries to run a command, which the evaluation guard refuses.
 */
final readonly class WritesDuringEvaluation implements SkillConditionEvaluator
{
    public function __construct(
        private JournalCommandDispatcher $dispatchers,
    ) {}

    public function evaluate(SkillRecipient $recipient, Data $parameters): ConditionResult
    {
        $this->dispatchers->run('number install', new InstallNumbersCommand());

        return ConditionResult::match('wrote');
    }
}
