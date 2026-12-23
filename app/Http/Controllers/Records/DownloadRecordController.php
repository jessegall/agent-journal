<?php

declare(strict_types=1);

namespace App\Http\Controllers\Records;

use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\Contracts\RecordTypeRegistry;
use App\Engine\Records\RecordReference;
use App\Http\Pages\Contracts\DownloadableRecord;
use App\Http\Requests\RecordDownloadRequest;
use Illuminate\Contracts\Routing\ResponseFactory;
use Illuminate\Database\Eloquent\Model;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Saves a record that can be a file, by its type and id, as Markdown.
 */
final readonly class DownloadRecordController
{
    public function __construct(
        private RecordTypeRegistry $records,
        private ResponseFactory $responses,
    ) {}

    /**
     * The record's text as a file to save; not found for a record that is gone or cannot be a file.
     */
    public function __invoke(RecordDownloadRequest $request, string $type, string $id): Response
    {
        $reference = new RecordReference($type, $id);

        $record = $this->records->findShownRecord($reference)
            ->flatMap(self::downloadableOf(...))
            ->getOrThrow(new NotFoundHttpException());

        $disposition = "attachment; filename=\"{$record->downloadName()}\"";

        $body = $record->downloadBody()->getOrElse(null);

        return $this->responses->make($body, 200, [
            'Content-Type' => 'text/markdown; charset=UTF-8',
            'Content-Disposition' => $disposition,
        ]);
    }

    /**
     * The record as one that can be a file; none for any other.
     *
     * @param  Model  $record
     * @return Option<DownloadableRecord>
     */
    private static function downloadableOf(Model $record): Option
    {
        if ($record instanceof DownloadableRecord) {
            return new Some($record);
        }

        return None::create();
    }
}
