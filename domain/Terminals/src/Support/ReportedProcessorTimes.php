<?php

declare(strict_types=1);

namespace Domain\Terminals\Support;

use App\Engine\Sessions\Models\DriverRun;
use App\Engine\Shell\ProcessorTimes;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/**
 * Keeps the processor times of an agent's programs that its waiter sends with a request now and then.
 */
final readonly class ReportedProcessorTimes
{
    /**
     * The header with the times, as <id>=<seconds>,<id>=<seconds>.
     */
    public const string TIMES_HEADER = 'Journal-Processor-Times';

    /**
     * The most times one request may hold.
     */
    private const int TIMES_LIMIT = 100;

    public function __construct(private ProcessorTimes $times) {}

    /**
     * Keeps the times of the request; one from an older bundle has none.
     */
    public function keep(DriverRun $run, Request $request): void
    {
        $header = (string) $request->header(self::TIMES_HEADER, '');
        $seconds = [];

        foreach (array_slice(explode(',', $header), 0, self::TIMES_LIMIT) as $entry) {
            [$id, $used] = [...explode('=', $entry, 2), ''];

            if (Str::isUlid($id) && is_numeric($used)) {
                $seconds[$id] = (float) $used;
            }
        }

        $this->times->record($run->actor_id, $seconds);
    }
}
