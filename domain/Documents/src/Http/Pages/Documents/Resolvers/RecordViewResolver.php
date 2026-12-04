<?php

declare(strict_types=1);

namespace Domain\Documents\Http\Pages\Documents\Resolvers;

use App\Http\Pages\Resolver;
use Domain\Documents\Http\Requests\RecordPageRequest;
use Domain\Documents\Http\View\Document\DocumentRecordRead;
use Domain\Documents\Http\View\Document\DocumentRecordView;
use Domain\Documents\Http\View\ReportRecordRead;
use Domain\Documents\Http\View\ReportRecordView;
use Spatie\LaravelData\Optional;

/**
 * The document or report the Documents page's address opens beside the list; none on the list alone.
 *
 * @extends Resolver<DocumentRecordView|ReportRecordView|Optional>
 */
final class RecordViewResolver extends Resolver
{
    public function __construct(
        private readonly RecordPageRequest $request,
        private readonly DocumentRecordRead $documents,
        private readonly ReportRecordRead $reports,
    ) {}

    public function resolve(): DocumentRecordView|ReportRecordView|Optional
    {
        if (! $this->request->isForRecord()) {
            return Optional::create();
        }

        if ($this->request->isForReport()) {
            return $this->reports->read($this->request);
        }

        return $this->documents->read($this->request);
    }
}
