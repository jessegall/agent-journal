<?php

declare(strict_types=1);

namespace Domain\Problems\Support;

use App\Models\Support\JournalBuilder;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Pages\Data\RecordCard;
use App\Support\Data\RecordIdentity;
use Domain\Problems\Models\Problem;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * The owner reads and links problems. An agent reads the problems handed to it.
 *
 * @deprecated
 */
#[Scoped]
final readonly class ProblemLinkSource implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Problem>
     */
    use ProvidesModelRecords;

    public function referenceWord(): string
    {
        return 'problem';
    }

    /**
     * A problem is never named by a number, so none names one.
     *
     * @throws RecordUnavailable
     */
    public function identityOf(int $number): RecordIdentity
    {
        throw RecordUnavailable::numbered($this->referenceWord(), $number);
    }

    protected function linkType(): string
    {
        return Problem::linkType();
    }

    protected function readableRecords(): JournalBuilder
    {
        return Problem::query();
    }

    protected function cardOf(Model $record): RecordCard
    {
        return $this->numberedCard($record, 'problem', $record->observation->title);
    }

    /**
     * Only a user, the problem's owner, links a problem; an agent it was handed to reads it.
     */
    protected function canChange(Model $record): bool
    {
        return true;
    }
}
