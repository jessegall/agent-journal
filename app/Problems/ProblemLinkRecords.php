<?php

declare(strict_types=1);

namespace App\Problems;

use App\Actors\ActorReference;
use App\Actors\Contracts\CurrentActor;
use App\Problems\Models\Problem;
use App\Problems\Problem\ProblemAccess;
use App\Records\Concerns\ProvidesModelRecords;
use App\Records\Contracts\RecordProvider;
use App\Records\Exceptions\RecordUnavailable;
use App\Records\Pages\Data\RecordCard;
use App\Support\BoundedReadBuilder;
use App\Support\Data\RecordIdentity;
use Illuminate\Container\Attributes\Scoped;
use Illuminate\Database\Eloquent\Model;

/**
 * The owner reads and links problems. An agent reads the problems handed to it.
 */
#[Scoped]
final readonly class ProblemLinkRecords implements RecordProvider
{
    /**
     * @use ProvidesModelRecords<Problem>
     */
    use ProvidesModelRecords;

    public function __construct(private CurrentActor $actors, private ProblemAccess $access) {}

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

    protected function readableRecords(): BoundedReadBuilder
    {
        $reader = $this->actors->actor();

        if ($this->access->isOwner()) {
            return Problem::query();
        }

        return Problem::query()->handedTo(ActorReference::fromStored($reader->actorType(), $reader->actorId()));
    }

    protected function cardOf(Model $record): RecordCard
    {
        return $this->numberedCard($record, 'problem', $record->observation->title, null);
    }

    /**
     * Only a user, the problem's owner, links a problem; an agent it was handed to reads it.
     */
    protected function canChange(Model $record): bool
    {
        return $this->access->isOwner();
    }
}
