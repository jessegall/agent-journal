<?php

declare(strict_types=1);

namespace Domain\Comments;

use App\Access\Contracts\PolicyProvider;
use App\Access\Dtos\PolicyDefinition;
use App\Agents\Enums\AccessType;
use App\Domains\Concerns\HasLinkRecords;
use App\Domains\Domain;
use App\Records\Contracts\LinkRecordProvider;
use App\Records\Contracts\ShareRecordContributor;
use App\Records\Dtos\ShareRecordDefinition;
use Domain\Chat\ChatDomain;
use Domain\Comments\Models\Comment;
use Domain\Comments\Policies\CommentPolicy;
use Domain\Comments\Repositories\Support\CommentRecordProvider;
use Domain\Comments\Support\CommentShareProvider;

final class CommentsDomain extends Domain implements
    LinkRecordProvider,
    PolicyProvider,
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

    public function policies(): array
    {
        return [new PolicyDefinition(CommentPolicy::class, [AccessType::Create])];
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
