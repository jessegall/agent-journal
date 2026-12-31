<?php

declare(strict_types=1);

namespace App\Engine\Extensions\Commands\StopExtensionInstall;

use App\Engine\Bus\Attributes\Handles;
use App\Engine\Bus\CommandHandler;
use App\Engine\Extensions\Jobs\RequestExtensionStop;
use App\Engine\Extensions\Models\PendingExtensionChange;
use App\Engine\Updates\Contracts\UpdateFolder;
use App\Engine\Updates\Dto\ExtensionRun;
use App\Engine\Updates\Enums\ExtensionStep;
use Carbon\CarbonImmutable;
use Generator;
use Illuminate\Support\Str;

#[Handles(StopExtensionInstallCommand::class)]
final readonly class StopExtensionInstallHandler extends CommandHandler
{
    public function __construct(private UpdateFolder $folder) {}

    /**
     * Notes the stop on the change shown and writes it for the updater after the commit; a change that another one
     * followed, or whose run is already switching over, goes on.
     *
     * @param  StopExtensionInstallCommand  $command
     * @return Generator<int, RequestExtensionStop, mixed, null>
     */
    public function handle(StopExtensionInstallCommand $command): Generator
    {
        $change = PendingExtensionChange::query()->whereKey($command->changeId)->first();

        if ($change === null) {
            return null;
        }

        $target = Str::lower($change->target_id);

        $isPast = $this->folder->extensionRun()->filter(self::isPastStopping(?, $target));

        if ($isPast->isDefined()) {
            return null;
        }

        $change->stop(CarbonImmutable::now());

        yield new RequestExtensionStop($change->id);

        return null;
    }

    /**
     * Whether the run is that of the target and past the step it can be stopped at.
     */
    private static function isPastStopping(ExtensionRun $run, string $target): bool
    {
        return $run->id === $target
            && $run->step
                ->filterNot(static fn (ExtensionStep $found): bool => $found->canStop($run->change))
                ->isDefined();
    }
}
