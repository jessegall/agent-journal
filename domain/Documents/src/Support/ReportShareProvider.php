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

        // ----------[ Resolvers ]----------

        #[Resolver]
        private ReportResolver $report,

        // ----------[ Dependencies ]----------

        private PublicCommentRepository $comments,

    ) {}

    public function canDisclose(RecordIdentity $record): bool
    {
        return $record->type === Report::linkType() && $this->report->isSharedPublished($record->id)->resolve();
    }

    /**
     * @throws RecordUnavailable when the report is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        $report = $this->report->ofId($record->id)->refusing(RecordUnavailable::forActor($record))->one()->resolve();

        return $report->projectOwner();
    }

    /**
     * @throws RecordUnavailable
     * @throws ContentTooLarge when the stored body is larger than a body may be
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        $unavailable = RecordUnavailable::forActor($read->record);
        $report = $this->report->sharedPublishedWithId($read->record->id)->refusing($unavailable)->one()->resolve();

        $bytes = $this->report->bodyBytesFor($report->id)->resolve();

        if ($bytes > MarkdownText::BODY_BYTES) {
            throw ContentTooLarge::field("body of report {$report->number}", '1 MiB');
        }

        $budget->chargeText($bytes);

        $body = $this->report->bodyFor($report->id)->resolve();

        return new SharedContent($report->shareCard, $body);
    }

    private function linkType(): string
    {
        return Report::linkType();
    }

    private function cardsOf(array $ids): array
    {
        $reports = $this->report->sharedPublishedAmongWithColumns($ids, self::CARD_COLUMNS)->many()->resolve();

        return array_values($reports->map(fn (Report $report) => $report->share_card)->all());
    }
}
