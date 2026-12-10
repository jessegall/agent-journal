<?php

declare(strict_types=1);

namespace Domain\Questions\Providers;

use App\Domains\ScriptClassRegistry;
use Domain\Questions\Events\QuestionAnswered;
use Illuminate\Support\ServiceProvider;

/**
 * @deprecated
 */
final class QuestionsServiceProvider extends ServiceProvider
{
    public function boot(ScriptClassRegistry $scriptClasses): void
    {
        $scriptClasses->register(QuestionAnswered::class);
    }
}
