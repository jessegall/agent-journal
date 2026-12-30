<?php

declare(strict_types=1);

namespace App\Http\Spotlight\Sources;

use App\Engine\Shell\Commands\StopProcess\StopProcessCommand;
use App\Engine\Shell\Models\Process;
use App\Enums\Icon;
use App\Http\Actions\PageCommandAccess;
use App\Http\Data\PageActionData;
use App\Http\Menus\Data\MenuItemData;
use App\Http\Spotlight\Contracts\SpotlightSource;
use App\Http\Spotlight\Data\SpotlightItemData;
use App\Http\Spotlight\Enums\SpotlightType;
use Override;

/**
 * Stop process, which then asks which of the processes that run in the background.
 */
final readonly class ProcessSpotlight implements SpotlightSource
{
    /**
     * The most processes the line offers.
     */
    private const int PROCESS_LIMIT = 10;

    public function __construct(private PageCommandAccess $access) {}

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function items(): array
    {
        $running = Process::query()->runningInBackground()->oldest('status')->oldest('queue_order')->limit(self::PROCESS_LIMIT)->get();
        $stops = [];

        foreach ($running as $process) {
            if ($this->access->passesGuards(new StopProcessCommand($process->id))) {
                $stops[] = self::stopOf($process);
            }
        }

        if ($stops === []) {
            return [];
        }

        $item = MenuItemData::options('stop-process', __('core.spotlight.stop_process'), $stops, Icon::Stop);

        return [SpotlightItemData::of(SpotlightType::Action, $item->asDangerous())];
    }

    /**
     * The item that stops the process.
     */
    private static function stopOf(Process $process): MenuItemData
    {
        $stop = PageActionData::ofCommand($process->shownName(), StopProcessCommand::class, $process->id)
            ->withIcon(Icon::Stop)
            ->asDangerous();

        return MenuItemData::fromPageActionData($stop);
    }
}
