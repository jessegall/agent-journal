<?php

declare(strict_types=1);

namespace Domain\Chat\Concerns;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use App\Engine\Sessions\Dto\RunOrigin;
use Domain\Chat\Contracts\ChatApi;
use Domain\Chat\Dto\RecordLine;

/**
 * A job that writes a line about one record in the chat of the run that made or read it.
 *
 * @property-read Option<RunOrigin> $origin  the run behind the request; none outside a run
 */
trait MarksRecord
{
    /**
     * Writes the line; nothing outside a run, or for a record that is gone.
     */
    public function handle(ChatApi $chat): void
    {
        foreach ($this->origin as $origin) {
            foreach ($this->line() as $line) {
                $chat->mark(
                    $origin,
                    self::class,
                    $line->tool,
                    $line->record->id,
                    $line->key,
                    $line->title,
                    openedRecord: new Some($line->record),
                );
            }
        }
    }

    /**
     * The line of the record under its title, drawn by the mark with the key.
     *
     * @param  RecordReference  $record
     * @param  string  $title
     * @param  class-string  $tool  the tool that made or read it
     * @param  string  $key
     * @return RecordLine
     */
    private static function lineAbout(RecordReference $record, string $title, string $tool, string $key): RecordLine
    {
        return new RecordLine($record, $title, $tool, $key);
    }

    /**
     * What the line says; none for a record that is gone.
     *
     * @return Option<RecordLine>
     */
    abstract protected function line(): Option;
}
