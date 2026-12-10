<?php

declare(strict_types=1);

namespace Domain\Comments\Providers;

use App\Deprecated\Domains\ScriptClassRegistry;
use App\Deprecated\Support\ProjectCode;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Contracts\CommentSource as CommentSourceContract;
use Domain\Comments\Support\CommentSource;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the comment readers and loads the comment routes and console commands.
 *
 * @deprecated
 */
final class CommentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommentSourceContract::class, CommentSource::class);
    }

    public function boot(ScriptClassRegistry $scriptClasses): void
    {
        $scriptClasses->register(PostCommentCommand::class);

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/comments.php');
        $this->commands(ProjectCode::consoleCommandsBeside(__DIR__));
    }
}
