<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Projects\Dtos\ProjectOwner;
use App\Records\Contracts\ShareBudget;
use App\Records\Contracts\ShareRecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Skills\Exceptions\ContentTooLarge;
use App\Support\Data\RecordIdentity;
use App\Support\IdList;
use App\Support\MarkdownText;
use App\Support\ShareContentRequest;
use App\Support\SharedContent;
use Domain\Documents\Concerns\SharesPublishedRecords;
use Domain\Documents\Http\Resolvers\ReportShareCardResolver;
use Domain\Documents\Models\Report;
use Domain\Documents\Resolvers\ReportResolver;

/**
 * Reports for a public share: a filed report discloses its immutable body, measured in the database before it is
 * loaded.
 *
 * @deprecated
 */
final readonly class ReportShareProvider implements ShareRecordProvider
{
    use SharesPublishedRecords;

    public function canDisclose(RecordIdentity $record): bool
    {
        $report = ReportResolver::option($record->id)->resolve();

        return $record->type === Report::linkType() && $report->filter(self::isFiled(...))->isDefined();
    }

    /**
     * @throws RecordUnavailable when the report is missing
     */
    public function ownerOf(RecordIdentity $record): ProjectOwner
    {
        $report = ReportResolver::option($record->id)->resolve()->getOrThrow(RecordUnavailable::forActor($record));

        return $report->projectOwner();
    }

    /**
     * @throws RecordUnavailable
     * @throws ContentTooLarge when the stored body is larger than a body may be
     */
    public function content(ShareContentRequest $read, ShareBudget $budget): SharedContent
    {
        $unavailable = RecordUnavailable::forActor($read->record);
        $found = ReportResolver::option($read->record->id)->resolve();
        $report = $found->filter(self::isFiled(...))->getOrThrow($unavailable);

        $bytes = strlen($report->body);

        if ($bytes > MarkdownText::BODY_BYTES) {
            throw ContentTooLarge::field("body of report {$report->number}", '1 MiB');
        }

        $budget->chargeText($bytes);

        $body = $report->body;

        return new SharedContent($report->shareCard, $body);
    }

    private function linkType(): string
    {
        return Report::linkType();
    }

    private function cardsOf(array|string ...$ids): array
    {
        $flatIds = IdList::flatten($ids);

        $reports = ReportShareCardResolver::of($flatIds)->resolve();

        return [...$reports->map(fn (Report $report) => $report->share_card)];
    }

    private static function isFiled(Report $report): bool
    {
        return $report->isFiled();
    }
}
