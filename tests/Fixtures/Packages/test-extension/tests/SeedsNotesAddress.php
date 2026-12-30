<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Engine\Bus\Contracts\CommandBus;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plans\Commands\CreatePlan\CreatePlanCommand;
use Domain\Plans\Data\CreatePlanData;
use Domain\Plans\PlansDomain;
use Domain\Profiles\Commands\CreateProfile\CreateProfileCommand;
use Domain\Profiles\Data\CreateProfileData;
use Domain\Profiles\ProfilesDomain;
use Illuminate\Contracts\Foundation\Application;
use Tests\Support\Extensions\SeedsExtensionRecords;

/**
 * The values of the addresses of the notes pages that no record of their own type stands for.
 */
#[RequiresOptionalDomain(PlansDomain::class)]
#[RequiresOptionalDomain(ProfilesDomain::class)]
final class SeedsNotesAddress implements SeedsExtensionRecords
{
    /**
     * A profile under a role, and the two records a page waits on.
     *
     * @return array<string, string>
     */
    public function seed(Application $app): array
    {
        $commands = $app->make(CommandBus::class);
        $provider = new ClaudeAccountProvider();
        $profile = CreateProfileData::validateAndCreate([
            'name' => 'Reader of notes',
            'driver' => $provider->key(),
            'model' => $provider->models()->cheapest()->key(),
            'brief' => 'Read the notes.',
        ]);
        $plan = CreatePlanData::new(title: 'Read', brief: 'The notes.');
        $first = $commands->dispatch(new CreatePlanCommand($plan))->id;
        $second = $commands->dispatch(new CreatePlanCommand($plan))->id;
        $reader = $commands->dispatch(new CreateProfileCommand($profile))->id;

        return [
            'test-notes/roles/{role}' => $reader,
            'test-notes/waiting/{first}' => "plan:{$first}",
            'test-notes/waiting/{first}/{second}' => "plan:{$second}",
        ];
    }
}
