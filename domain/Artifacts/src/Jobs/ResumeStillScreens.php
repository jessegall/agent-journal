<?php

declare(strict_types=1);

namespace Domain\Artifacts\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RunEvery;
use Carbon\CarbonImmutable;
use Domain\Artifacts\Commands\GiveBackStillScreens\GiveBackStillScreensCommand;
use Domain\Artifacts\Enums\ScreenState;
use Domain\Artifacts\Models\Artifact;
use Domain\Artifacts\Models\ArtifactScreen;
use Domain\Artifacts\Models\ArtifactVersion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Bus\Dispatcher;
use Illuminate\Contracts\Queue\ShouldQueue;

/**
 * Gives back the screens a lost worker was writing, and asks again for those that wait too long.
 */
#[RunEvery(1)]
final class ResumeStillScreens implements BusMessage, ShouldQueue
{
    use Queueable;

    private const int ROUND_LIMIT = 100;

    private const int LOST_MINUTES = 3;

    public function handle(CommandBus $commands, Dispatcher $jobs): void
    {
        $due = CarbonImmutable::now()->subMinutes(self::LOST_MINUTES);

        $lost = ArtifactScreen::query()->where('state', ScreenState::Writing)->where('claimed_at', '<', $due)
            ->limit(self::ROUND_LIMIT)->get();

        if ($lost->isNotEmpty()) {
            $commands->dispatch(new GiveBackStillScreensCommand(array_values($lost->modelKeys())));
        }

        $waiting = ArtifactScreen::query()->where('state', ScreenState::Waiting)->where('updated_at', '<', $due)
            ->limit(self::ROUND_LIMIT)->get();

        $versions = $lost->concat($waiting)->pluck('version_id')->unique()->values()->all();

        if ($versions === []) {
            return;
        }

        $actors = ArtifactVersion::queryUnder(Artifact::query())->whereKey($versions)->get()
            ->pluck('actor_id')->unique();

        foreach ($actors as $actorId) {
            $jobs->dispatch(new MakeStillScreens($actorId));
        }
    }
}
