<?php

declare(strict_types=1);

namespace Domain\Integrations\Jobs;

use App\Engine\Bus\Contracts\BusMessage;
use App\Engine\Domains\Attributes\RunEvery;
use Domain\Integrations\Models\ProjectGithubAccount;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Support\Facades\Bus;

/**
 * Resumes overdue project account checks.
 */
#[RunEvery(1)]
final class ResumeProjectAccountChoices implements BusMessage, ShouldQueue
{
    public function handle(): void
    {
        $before = now()->subMinutes(5);
        $choices = ProjectGithubAccount::query()->where('choice_started_at', '<=', $before)
            ->orderBy('choice_started_at')->limit(20)->get();

        foreach ($choices as $choice) {
            $id = $choice->choice_id->get();
            $claimed = ProjectGithubAccount::query()->whereKey($choice->id)
                ->where('choice_id', $id)->where('choice_started_at', '<=', $before)
                ->update(['choice_started_at' => now()]);

            if ($claimed === 1) {
                Bus::dispatch(new ChooseAccountForProject(
                    $choice->choice_account_id->get(),
                    $choice->project_id,
                    $choice->choice_actor_id->get(),
                    $id,
                ));
            }
        }
    }
}
