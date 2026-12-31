<?php

declare(strict_types=1);

namespace App\Engine\Recordings;

use App\Engine\Recordings\Dto\Recording;
use App\Engine\Utils\Contracts\SharedValues;

/**
 * The programs of a journal in development that stay on, each with the recording it takes part in, so a recording can
 * wait until every one of them follows it.
 */
final readonly class RecordedPrograms
{
    private const string KEY = 'recorded-programs';

    /**
     * How long the list is kept after the last program started, in seconds: a year.
     */
    private const int KEPT_SECONDS = 31_536_000;

    public function __construct(private SharedValues $values) {}

    /**
     * Notes that the program runs and takes part in the recording; an empty id is none.
     */
    public function add(string $program, string $recordingId = ''): void
    {
        $this->values->change(self::KEY, self::KEPT_SECONDS, static fn (array $programs): array => [
            ...$programs,
            $program => $recordingId,
        ]);
    }

    /**
     * Forgets the programs, as they ended.
     *
     * @param  list<string>  $ended
     */
    public function forget(array $ended): void
    {
        $this->values->change(
            self::KEY,
            self::KEPT_SECONDS,
            static fn (array $programs): array => array_diff_key($programs, array_flip($ended)),
        );
    }

    /**
     * The programs that run now.
     *
     * @return list<string>
     */
    public function all(): array
    {
        return array_keys($this->values->read(self::KEY));
    }

    /**
     * Those of the programs that do not take part in the recording yet.
     *
     * @param  Recording  $recording
     * @param  list<string>  $programs
     * @return list<string>
     */
    public function missingIn(Recording $recording, array $programs): array
    {
        $following = array_keys($this->values->read(self::KEY), $recording->id, true);

        return array_values(array_diff($programs, $following));
    }
}
