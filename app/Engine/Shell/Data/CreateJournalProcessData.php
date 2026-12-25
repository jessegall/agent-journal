<?php

declare(strict_types=1);

namespace App\Engine\Shell\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Records\RecordReference;
use App\Engine\Shell\Enums\ProcessType;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What a process of the journal itself is made with: the record it works on, its name, the words that say what it runs,
 * what it is for and what it is shown with.
 */
final class CreateJournalProcessData extends CommandData
{
    /**
     * @param  string  $journalWork  the reference to the record, as type:id
     * @param  string  $actorId  who set it off
     * @param  string  $name
     * @param  string  $command
     * @param  ProcessType  $type
     * @param  Option<string>  $workSubject  such as the inbox whose agent set it off; none for work no chat shows
     */
    public function __construct(
        #[Max(80)]
        public readonly string $journalWork,
        #[Ulid]
        public readonly string $actorId,
        #[Max(120)]
        public readonly string $name,
        #[Max(4000)]
        public readonly string $command,
        public readonly ProcessType $type,
        public readonly Option $workSubject,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  RecordReference  $work
     * @param  string  $actorId
     * @param  string  $name
     * @param  string  $command
     * @param  Option<string>  $workSubject
     * @param  ProcessType  $type
     * @return static
     */
    public static function new(
        RecordReference $work,
        string $actorId,
        string $name,
        string $command,
        Option $workSubject = new None(),
        ProcessType $type = ProcessType::Test,
    ): static {
        return self::validateAndCreate([
            'journalWork' => $work->toText(),
            ...compact('actorId', 'name', 'command', 'type', 'workSubject'),
        ]);
    }
}
