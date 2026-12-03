<?php

declare(strict_types=1);

namespace Domain\Sequences\Dtos;

use Spatie\LaravelData\Dto;

/**
 * One step of a stored sequence as a command carries it: its id, its title, when it runs and when it is done.
 */
final class SequenceStep extends Dto
{
    public function __construct(
        public readonly string $id,
        public readonly string $title,
        public readonly string $runsWhen,
        public readonly string $doneWhen,
    ) {}

    /**
     * @return array{id: string, title: string, runsWhen: string, doneWhen: string}
     */
    public function toArray(): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'runsWhen' => $this->runsWhen,
            'doneWhen' => $this->doneWhen,
        ];
    }
}
