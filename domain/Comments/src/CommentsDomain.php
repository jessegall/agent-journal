<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Deprecated\Domains\Concerns\HasLinkRecords;
use App\Deprecated\Domains\Domain;
use App\Deprecated\Records\Contracts\LinkRecordProvider;
use App\Deprecated\Records\Contracts\ShareRecordContributor;
use App\Deprecated\Records\Dtos\ShareRecordDefinition;
use Domain\Chat\ChatDomain;
use Domain\Comments\Models\Comment;
use Domain\Comments\Support\CommentRecordProvider;
use Domain\Comments\Support\CommentShareProvider;

/**
 * @deprecated
 */
final class CommentsDomain extends Domain implements
    LinkRecordProvider,
    ShareRecordContributor
{
    use HasLinkRecords;

    public function description(): string
    {
        return 'Comments on records';
    }

    /**
     * @return list<class-string<Domain>>
     */
    public function requires(): array
    {
        return [
            ChatDomain::class,
        ];
    }

    public function linkRecords(): array
    {
        return [Comment::linkType() => CommentRecordProvider::class];
    }

    public function shareRecords(): array
    {
        return [
            new ShareRecordDefinition(
                Comment::linkType(),
                Comment::class,
                CommentShareProvider::class,
                [CommentShareProvider::CAPABILITY],
            ),
        ];
    }
}
