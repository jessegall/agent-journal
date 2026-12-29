<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Domains\Contracts\Journal;
use App\Engine\Records\RecordReference;
use App\Http\Dialogs\Contracts\ShareSectionSource;
use App\Http\Requests\ReturnToShareRequest;
use App\Http\Support\ShownRecordReader;
use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Redirector;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Leads back to the page of one version of a record someone was sharing, when they may still share it.
 */
final readonly class ReturnToShareController
{
    public function __construct(
        private ShownRecordReader $records,
        private Journal $journal,
        private Redirector $redirector,
    ) {}

    /**
     * The page of the version, from the type, id and number alone; not found for anything else.
     */
    public function __invoke(ReturnToShareRequest $request, string $type, string $id): RedirectResponse
    {
        $record = new RecordReference($type, $id);
        $text = $record->toText();

        $this->records->referenceTo($text);

        $this->records->assertSharable($text);

        foreach ($this->journal->extensions()->implementing(ShareSectionSource::class)->make() as $source) {
            foreach ($source->pageOf($record, $request->integer('version')) as $page) {
                return $this->redirector->to($page);
            }
        }

        throw new NotFoundHttpException();
    }
}
