<?php

declare(strict_types=1);

namespace Domain\Comments\Providers;

use App\Domains\ScriptClassRegistry;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use App\Support\ProjectCode;
use Domain\Comments\Contracts\CommentRepository as CommentResolverContract;
use Domain\Comments\Repositories\CommentRepository;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the comment readers and loads the comment routes and console commands.
 */
final class CommentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommentResolverContract::class, CommentRepository::class);
    }

    public function boot(ScriptClassRegistry $scriptClasses): void
    {
        $scriptClasses->register(PostCommentCommand::class);

        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/comments.php');
        $this->commands(ProjectCode::consoleCommandsBeside(__DIR__));
    }
}
