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
use App\Support\NamespaceExports;
use Domain\Chat\ChatDomain;
use Domain\Comments\Commands\PostComment\PostCommentCommand;
use Domain\Comments\Commands\PostTextComment\PostTextCommentCommand;
use Domain\Comments\Contracts\CommentRepository;
use Domain\Comments\Contracts\PublicCommentRepository;
use Domain\Comments\Data\CommentDetails;
use Domain\Comments\Data\CommentList;
use Domain\Comments\Data\RecordCommentLocation;
use Domain\Comments\Data\RecordCommentsSectionData;
use Domain\Comments\Data\RecordCommentView;
use Domain\Comments\Data\RecordReadsData;
use Domain\Comments\Data\TextCommentLocation;
use Domain\Comments\Data\TextCommentView;
use Domain\Comments\Enums\CommentType;
use Domain\Comments\Enums\WholeRecord;
use Domain\Comments\Events\CommentPosted;
use Domain\Comments\Models\Comment;
use Domain\Comments\Policies\CommentPolicy;
use Domain\Comments\Repositories\Support\CommentRecordProvider;
use Domain\Comments\Support\CommentShareProvider;
use Domain\Comments\Support\PublicComment;
use Domain\Comments\Support\PublicCommentPage;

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

    public function exports(): NamespaceExports
    {
        return NamespaceExports::make()
            ->commands(CommentCommand::class)
            ->commands(PostCommentCommand::class, PostTextCommentCommand::class)
            ->events(CommentPosted::class)
            ->contracts(CommentEntity::class, CommentRepository::class, PublicCommentRepository::class)
            ->values(
                CommentDetails::class,
                CommentList::class,
                RecordCommentLocation::class,
                RecordCommentView::class,
                TextCommentLocation::class,
                TextCommentView::class,
                WholeRecord::class,
                PublicComment::class,
                PublicCommentPage::class,
                CommentType::class,
                CommentPolicy::class,
                RecordReadsData::class,
                RecordCommentsSectionData::class,
            )
            ->build();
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
