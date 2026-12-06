<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Skills\Exceptions\ContentTooLarge;
use App\Support\Data\RecordIdentity;
use App\Support\MarkdownText;
use App\Support\Resolver\Attributes\Resolver;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use Domain\Comments\Contracts\PublicCommentRepository;
use Domain\Documents\Concerns\SharesPublishedRecords;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;

/**
 * Reports for a public share: a filed report discloses its immutable body, measured in the database before it is
 * loaded.
 */
final readonly class ReportShareProvider implements ShareRecordProvider
{
    use SharesPublishedRecords;

    private const array CARD_COLUMNS = [
        'id',
        'number',
        'title',
        'filed_at',
    ];

    public function __construct(
        private PublicCommentRepository $comments,
        #[Resolver]
        private ReportResolver $reportResolver,
    ) {}

    public function canDisclose(RecordIdentity $record): bool
    {
        return $record->type === Report::linkType() && Report::query()->sharedPublished()->whereKey(
            $record->id,
        )->exists();
    }

    /**
     * @throws RecordUnavailable when the report is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        $report = Report::query()
            ->whereKey($record->id)
            ->firstOr(RecordUnavailable::throwing()->forActor($record));

        return $report->projectOwner();
    }

    /**
     * @throws RecordUnavailable
     * @throws ContentTooLarge when the stored body is larger than a body may be
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        $report = Report::query()->sharedPublished()->whereKey($read->record->id)->firstOr(
            RecordUnavailable::throwing()->forActor($read->record),
        );

        $bytes = $this->reportResolver->bodyBytesOf($report->id)->resolve();

        if ($bytes > MarkdownText::BODY_BYTES) {
            throw ContentTooLarge::field("body of report {$report->number}", '1 MiB');
        }

        $budget->chargeText($bytes);

        return new SharedContent($report->shareCard, (string) Report::query()->whereKey($report->id)->value('body'));
    }

    private function linkType(): string
    {
        return Report::linkType();
    }

    private function cardsOf(array $ids): array
    {
        $reports = Report::query()->sharedPublished()->whereKey($ids)->get(self::CARD_COLUMNS);

        return array_values($reports->map(fn (Report $report) => $report->share_card)->all());
    }
}
