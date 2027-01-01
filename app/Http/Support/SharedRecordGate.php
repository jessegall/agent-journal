<?php

declare(strict_types=1);

namespace App\Http\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use App\Engine\Records\Exceptions\SharedPageRefused;
use App\Engine\Records\RecordReference;
use App\Engine\Sharing\SharedRecordReader;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

/**
 * Answers not found to a request about the link of a record that is not there for this person.
 */
final readonly class SharedRecordGate
{
    public function __construct(private CurrentActor $actors, private SharedRecordReader $records) {}

    /**
     * Refuses a record that is hidden or one the person may not share.
     */
    public function assertShared(RecordReference $record): void
    {
        try {
            $this->records->read($this->actors->actor(), $record);
        } catch (SharedPageRefused) {
            throw new NotFoundHttpException();
        }
    }
}
