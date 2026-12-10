<?php

declare(strict_types=1);

namespace Domain\Questions\Resources;

use App\Inboxes\Models\Inbox;
use App\Inboxes\Resources\InboxResource;
use App\Models\Support\Attributes\RelatedResourceOf;
use App\Models\Support\RelatedResource;
use App\Projects\Models\Project;
use App\Projects\Resources\ProjectResource;
use App\Records\Concerns\IncludesRecordMetadata;
use App\Records\RecordMetadata;
use Carbon\CarbonImmutable;
use Domain\Questions\Enums\QuestionType;
use Domain\Questions\Models\QuestionAnswerNotice;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Attributes\Validation\Ulid;
use Spatie\LaravelData\Resource;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * A question as it is sent out: the one value the model gives through asResource().
 *
 * @deprecated
 */
#[TypeScript]
final class QuestionResource extends Resource
{
    use IncludesRecordMetadata;

    /**
     * @param  RelatedResource<QuestionAnswerNoticeResource>  $answerNotice
     * @param  RelatedResource<InboxResource>  $inbox
     * @param  RelatedResource<ProjectResource>  $project
     */
    public function __construct(
        #[Ulid]
        public readonly string $projectId,
        #[Ulid]
        public readonly string $inboxId,
        public readonly string $senderType,
        #[Ulid]
        public readonly string $senderId,
        public readonly string $targetType,
        #[Ulid]
        public readonly string $targetId,
        public readonly string $text,
        public readonly QuestionType $type,
        public readonly string|null $answer,
        public readonly CarbonImmutable|null $answeredAt,
        #[Hidden]
        public readonly RecordMetadata $recordMetadata,
        #[RelatedResourceOf(QuestionAnswerNotice::class)]
        public readonly RelatedResource $answerNotice = new RelatedResource(),
        #[RelatedResourceOf(Inbox::class)]
        public readonly RelatedResource $inbox = new RelatedResource(),
        #[RelatedResourceOf(Project::class)]
        public readonly RelatedResource $project = new RelatedResource(),
    ) {}
}
