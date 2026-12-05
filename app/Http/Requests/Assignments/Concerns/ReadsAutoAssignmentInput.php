<?php

declare(strict_types=1);

namespace App\Http\Requests\Assignments\Concerns;

use App\Actors\ActorReference;
use App\Actors\Contracts\ActorTypes;
use App\Http\Requests\Concerns\ReadsOptionalInput;
use App\Support\AutoAssignmentKey;
use App\Support\RecordReference;
use Illuminate\Validation\Rule;

/**
 * The inputs of an auto-assignment command: the actor and record type it is for, the candidates with the records it lists
 * or the record it is about as users name them, such as task 3 or plan 12, the size and the revision the caller
 * read. Who calls comes from the request's actor alone.
 */
trait ReadsAutoAssignmentInput
{
    use ReadsOptionalInput;

    /**
     * @return array<string, list<mixed>>
     */
    protected function keyRules(ActorTypes $actorTypes): array
    {
        return [
            'actorType' => [
                'required',
                Rule::in($actorTypes->requestTypes()),
            ],
            'actorId' => [
                'required',
                'ulid',
            ],
            'assignableType' => [
                'required',
                'string',
                'max:100',
            ],
            'agent' => ['prohibited'],
            'session' => ['prohibited'],
            'actor' => ['prohibited'],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function candidatesRules(): array
    {
        return [
            'candidates' => [
                'required',
                'string',
                'max:100',
            ],
            'records' => [
                'present',
                'array',
                'max:1000',
            ],
            'records.*' => [
                'string',
                'max:64',
            ],
            'target' => [
                'nullable',
                'string',
                'max:64',
            ],
            'size' => [
                'required',
                'integer',
            ],
        ];
    }

    /**
     * @return array<string, list<mixed>>
     */
    protected function revisionRules(): array
    {
        return ['expectedRevision' => [
            'required',
            'integer',
            'min:0',
        ]];
    }

    public function key(): AutoAssignmentKey
    {
        return new AutoAssignmentKey(
            ActorReference::fromStored(
                $this->string('actorType')->toString(),
                $this->string('actorId')->lower()->toString(),
            ),
            $this->string('assignableType')->toString(),
        );
    }

    /**
     * The records the candidates hold, as users name them, such as task 12.
     *
     * @return list<RecordReference>
     */
    public function recordReferences(): array
    {
        $records = array_map(strval(...), $this->array('records'));
        $names = array_values($records);

        return array_map(RecordReference::parse(...), $names);
    }

    /**
     * The record the candidates is about, when the call names one.
     */
    public function targetReference(): RecordReference|null
    {
        $target = $this->optionalString('target');

        if ($target === null) {
            return null;
        }

        return RecordReference::parse($target);
    }

    public function candidatesKey(): string
    {
        return $this->string('candidates')->toString();
    }

    public function size(): int
    {
        return $this->integer('size');
    }

    public function expectedRevision(): int
    {
        return $this->integer('expectedRevision');
    }
}
