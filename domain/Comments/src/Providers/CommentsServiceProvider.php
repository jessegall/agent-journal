<?php

declare(strict_types=1);

namespace Domain\Comments\Providers;

use App\Support\ProjectCode;
use Domain\Comments\Contracts\CommentLookup as CommentResolverContract;
use Domain\Comments\Contracts\PublicCommentLookup as PublicCommentResolverContract;
use Domain\Comments\Lookups\CommentLookup;
use Domain\Comments\Lookups\PublicCommentLookup;
use Illuminate\Support\ServiceProvider;

/**
 * Binds the comment readers and loads the comment routes and console commands.
 */
final class CommentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(CommentResolverContract::class, CommentLookup::class);
        $this->app->bind(PublicCommentResolverContract::class, PublicCommentLookup::class);
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(dirname(__DIR__, 2).'/routes/comments.php');
        $this->commands(ProjectCode::consoleCommandsIn(dirname(__DIR__)));
    }
}
