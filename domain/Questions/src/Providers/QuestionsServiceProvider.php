<?php

declare(strict_types=1);

namespace Domain\Questions\Providers;

use App\Access\Contracts\GrantRegistry;
use App\Agents\Enums\AccessType;
use App\Domains\ScriptClassRegistry;
use Domain\Questions\Contracts\QuestionSummaryReader as QuestionSummaryReaderContract;
use Domain\Questions\Events\QuestionAnswered;
use Domain\Questions\Policies\QuestionPolicy;
use Domain\Questions\Support\QuestionSummaryReader;
use Illuminate\Support\ServiceProvider;

final class QuestionsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(QuestionSummaryReaderContract::class, QuestionSummaryReader::class);
    }

    public function boot(ScriptClassRegistry $scriptClasses, GrantRegistry $members): void
    {
        $scriptClasses->register(QuestionAnswered::class);
        $members->allowAccesses(GrantRegistry::INBOX_MEMBER, QuestionPolicy::class, [AccessType::AnswerQuestion]);
    }
}
