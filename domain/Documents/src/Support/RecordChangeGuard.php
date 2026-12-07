<?php

declare(strict_types=1);

namespace Domain\Documents\Support;

use App\Access\Exceptions\ActorNotAllowed;
use App\Actors\Contracts\CurrentActor;
use App\Agents\Enums\AccessType;
use App\Support\Reflection\Contracts\TypeReflector;
use Domain\Documents\Models\Document;
use Illuminate\Contracts\Auth\Access\Gate;
use Illuminate\Database\Eloquent\Model;

/**
 * Who may change a document or a report: the actor that created it, or an actor granted changing others' records.
 */
final readonly class RecordChangeGuard
{
    public function __construct(
        private CurrentActor $actors,
        private Gate $authorizer,
        private TypeReflector $reflections,
    ) {}

    /**
     * @throws ActorNotAllowed
     */
    public function requireChangeOf(Model $record): void
    {
        if (! $this->canChange($record)) {
            throw ActorNotAllowed::to(AccessType::AdministerDocuments, 'document');
        }
    }

    public function canChange(Model $record): bool
    {
        return $this->isCreatedByActor($record)
            || $this->authorizer->allows(AccessType::AdministerDocuments->ability(), Document::class);
    }

    private function isCreatedByActor(Model $record): bool
    {
        $type = $this->reflections->of($record);

        return $type->hasMethod('isCreatedBy')
            && $type->invokeMethod('isCreatedBy', $record, $this->actors->actor()) === true;
    }
}
