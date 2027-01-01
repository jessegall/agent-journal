<?php

declare(strict_types=1);

namespace Domain\Profiles\Tests\Commands;

use App\Drivers\Claude\ClaudeAccountProvider;
use App\Drivers\Claude\Effort;
use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\Accounts\Exceptions\DriverSettingRefused;
use App\Engine\Instructions\InstructionComposer;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\Profiles\Commands\AddProfileAgent\AddProfileAgentCommand;
use Domain\Profiles\Commands\UpdateProfile\UpdateProfileCommand;
use Domain\Profiles\Data\ProfileAccessData;
use Domain\Profiles\Data\UpdateProfileData;
use Domain\Profiles\Events\ProfileUpdated;
use Domain\Profiles\Exceptions\ProfileRefused;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsOwnProfiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\Attributes\WritesRecords;
use Tests\Support\EngineTestCase;

#[TestSubject(UpdateProfileCommand::class)]
final class UpdateProfileTest extends EngineTestCase
{
    use SeedsAccounts;
    use SeedsOwnProfiles;

    private const string BRIEF = 'Write the code the task asks for.';

    public function test_another_preferred_driver_takes_the_choice_the_profile_has_for_it(): void
    {
        $made = $this->profile();
        $choice = ['driver' => 'codex', 'model' => 'gpt-6-luna', 'effort' => 'high'];

        $this->dispatch(new UpdateProfileCommand(
            $made->id,
            UpdateProfileData::validateAndCreate(['choices' => [$choice]]),
        ));

        $changed = $this->dispatch(new UpdateProfileCommand(
            $made->id,
            UpdateProfileData::validateAndCreate(['driver' => 'codex']),
        ));

        $this->assertSame(['gpt-6-luna', 'high'], [$changed->model, $changed->effort]);
        $this->assertSame('sonnet', $changed->choices[0]->model);
    }

    public function test_an_agent_never_changes_the_image_of_its_own_profile(): void
    {
        $profile = $this->profile();
        $agent = $this->agentActor();
        $change = new UpdateProfileCommand($profile->id, UpdateProfileData::new(toolkitImageId: 'another-image'));

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));

        $this->assertThrows(
            fn () => $this->asActor($agent, fn () => $this->dispatch($change)),
            ProfileRefused::class,
        );
    }

    public function test_the_segments_given_change(): void
    {
        $profile = $this->profile();

        $this->recordEvents();

        $updated = $this->dispatch(
            new UpdateProfileCommand($profile->id, UpdateProfileData::new(model: 'opus')),
        );

        $this->assertSame('opus', $updated->model);
        $this->assertRaised(ProfileUpdated::class);
    }

    public function test_a_model_no_longer_offered_stays_until_the_start_changes(): void
    {
        $profile = $this->profile();

        $this->storeRetiredModel();

        $renamed = $this->dispatch(
            new UpdateProfileCommand(
                $profile->id,
                UpdateProfileData::new('Builder', new ClaudeAccountProvider(), 'retired'),
            ),
        );

        $this->assertSame('retired', $renamed->model);

        $change = new UpdateProfileCommand($profile->id, UpdateProfileData::new(effort: Effort::High->value));

        $this->assertThrows(fn () => $this->dispatch($change), DriverSettingRefused::class);
    }

    public function test_only_a_user_changes_what_the_agents_may_use_of_other_parts(): void
    {
        $profile = $this->profile();
        $shared = UpdateProfileData::new(access: ProfileAccessData::from(['grants' => ['secrets' => ['shared']]]));
        $agent = $this->agentActor();

        $this->assertThrows(
            fn (): mixed => $this->asActor(
                $agent,
                fn (): mixed => $this->dispatch(new UpdateProfileCommand($profile->id, $shared)),
            ),
            ProfileRefused::class,
        );

        $this->dispatch(new UpdateProfileCommand($profile->id, $shared));

        $this->assertSame(['secrets' => ['shared']], Profile::query()->findOrFail($profile->id)->access->grants);

        $tools = UpdateProfileData::new(access: ProfileAccessData::from(['journalTools' => ['tasks_index']]));

        $this->asActor($agent, fn (): mixed => $this->dispatch(new UpdateProfileCommand($profile->id, $tools)));

        $this->assertSame(['secrets' => ['shared']], Profile::query()->findOrFail($profile->id)->access->grants);
    }

    public function test_a_rename_keeps_the_digest_and_who_wrote_the_brief(): void
    {
        $profile = $this->profile();
        $before = Profile::query()->findOrFail($profile->id);

        $this->asActor(
            $this->newActor(),
            fn () => $this->dispatch(
                new UpdateProfileCommand($profile->id, UpdateProfileData::new('Builder')),
            ),
        );

        $renamed = Profile::query()->findOrFail($profile->id);

        $this->assertSame([$before->text_digest, $before->text_actor_id->get()], [
            $renamed->text_digest,
            $renamed->text_actor_id->get(),
        ]);
    }

    public function test_an_agent_reads_its_profile_brief_last_and_misses_only_the_pieces_its_profile_switched_off(): void
    {
        $profile = $this->profile();
        $other = $this->profile();
        $agent = $this->savedActor();
        $neighbour = $this->savedActor();

        $this->dispatch(new AddProfileAgentCommand($profile->id, $agent->actorId()));
        $this->dispatch(new AddProfileAgentCommand($other->id, $neighbour->actorId()));

        $this->dispatch(
            new UpdateProfileCommand($profile->id, UpdateProfileData::new(excludedInstructions: ['shell'])),
        );

        $text = $this->textFor($agent);

        $this->assertStringEndsWith(self::BRIEF, $text);
        $this->assertStringNotContainsString(self::heading('shell'), $text);
        $this->assertStringContainsString(self::heading('shell'), $this->textFor($neighbour));
    }

    public function test_a_brief_with_an_unknown_placeholder_is_refused(): void
    {
        $profile = $this->profile();

        $this->expectException(ValidationException::class);

        $this->dispatch(
            new UpdateProfileCommand($profile->id, UpdateProfileData::new(brief: 'You are {{ agent.mood }}.')),
        );
    }

    /**
     * A new actor the journal keeps.
     */
    private function savedActor(): Actor
    {
        return $this->newActor();
    }

    /**
     * The instructions of the actor.
     */
    private function textFor(Actor $actor): string
    {
        return $this->app->make(InstructionComposer::class)->textFor($actor);
    }

    /**
     * The line that names a piece in the composed text.
     */
    private static function heading(string $key): string
    {
        return implode(' ', ['===', $key, '===']);
    }

    /**
     * Stores a model name the driver no longer offers on every profile.
     */
    #[WritesRecords('a model the driver no longer offers was stored by an older version; no command stores one now')]
    private function storeRetiredModel(): void
    {
        $choice = ['driver' => 'claude', 'model' => 'retired', 'effort' => 'medium'];

        DB::table('profiles')->update(['choices' => json_encode([$choice])]);
    }
}
