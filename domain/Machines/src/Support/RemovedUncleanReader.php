<?php

declare(strict_types=1);

namespace Domain\Machines\Support;

use App\Engine\Actors\Contracts\CurrentActor;
use Domain\Machines\Enums\MachineLogType;
use Domain\Machines\Models\MachineLogLine;

/**
 * The viewer's machines that were removed while off.
 */
final readonly class RemovedUncleanReader
{
    private const int DAYS = 7;

    private const int MOST = 5;

    public function __construct(private CurrentActor $current) {}

    /**
     * What each says, the newest first.
     *
     * @return list<string>
     */
    public function read(): array
    {
        return MachineLogLine::query()
            ->forActor($this->current->actor())
            ->where('type', MachineLogType::RemovedUnclean)
            ->where('last_at', '>', now()->subDays(self::DAYS))
            ->newestFirst()
            ->limit(self::MOST)
            ->get()
            ->map(static fn (MachineLogLine $line): string => __('machines.not_cleaned', [
                'name' => $line->name->getOrElse(''),
            ]))
            ->values()
            ->all();
    }
}
