<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Options\Option;
use App\Engine\Shell\ProcessorTimeCache;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Records the processor times of an agent's commands, which its waiter sends with a request now and then.
 */
final readonly class ProcessorTimeRecorder
{
    /**
     * The header with the times, as <id>=<seconds>,<id>=<seconds>.
     */
    public const string TIMES_HEADER = 'Journal-Processor-Times';

    /**
     * The most times one request may hold.
     */
    private const int TIMES_LIMIT = 100;

    public function __construct(private ProcessorTimeCache $times) {}

    /**
     * Records the times of the agent's request; a request from an older bundle has none.
     */
    public function record(string $actorId, Request $request): void
    {
        foreach (Option::fromValue($request->header(self::TIMES_HEADER)) as $header) {
            $entries = explode(',', (string) $header, self::TIMES_LIMIT);

            $this->times->record($actorId, self::secondsIn($entries));
        }
    }

    /**
     * The seconds by the id of the process or segment, without entries that name no id or no number.
     *
     * @param  list<string>  $entries
     * @return array<string, float>
     */
    private static function secondsIn(array $entries): array
    {
        $seconds = [];

        foreach ($entries as $entry) {
            $id = Str::before($entry, '=');
            $used = Str::after($entry, '=');

            if (Str::isUlid($id) && is_numeric($used)) {
                $seconds[$id] = (float) $used;
            }
        }

        return $seconds;
    }
}
