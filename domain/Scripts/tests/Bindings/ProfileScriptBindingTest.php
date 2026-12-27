<?php

declare(strict_types=1);

namespace Domain\Scripts\Tests\Bindings;

use App\Engine\Options\None;
use App\Engine\Options\Some;
use App\Engine\Records\RecordReference;
use Domain\Profiles\Models\Profile;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Scripts\Bindings\ProfileScriptBinding;
use Domain\Scripts\Commands\CreateScript\CreateScriptCommand;
use Domain\Scripts\Commands\UpdateScript\UpdateScriptCommand;
use Domain\Scripts\Data\CreateScriptData;
use Domain\Scripts\Data\UpdateScriptData;
use Domain\Scripts\Runs\CompiledScriptCache;
use Inertia\Testing\AssertableInertia;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ProfileScriptBinding::class)]
final class ProfileScriptBindingTest extends EngineTestCase
{
    use SeedsProfiles;

    private const string STOP_SOURCE = "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n";

    public function test_a_script_of_a_profile_stays_out_of_the_list_and_keeps_its_record(): void
    {
        $this->actor();

        $binding = $this->bindingOf($this->profile()->id);

        $data = CreateScriptData::new('Profile', self::STOP_SOURCE);

        $script = $this->dispatch(new CreateScriptCommand(new Some($binding->toText()), $data));

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'binding_type' => $binding->type,
            'binding_id' => $binding->id,
        ]);

        $blocks = $this->domain(CompiledScriptCache::class)->blocksOf('Journal.Agents.Hooks.StopRequested');

        $this->assertEquals([new Some($binding->toText())], array_column($blocks, 'binding'));

        $this->get(route('scripts.index'))->assertInertia(fn (AssertableInertia $page) => $page
            ->has('results.items', 0)
            ->etc());
    }

    public function test_a_script_of_a_profile_somebody_else_created_is_made_too(): void
    {
        $this->actor();

        $binding = $this->bindingOf($this->profile()->id);

        $this->actor();

        $data = CreateScriptData::new('Shared', self::STOP_SOURCE);

        $this->dispatch(new CreateScriptCommand(new Some($binding->toText()), $data));

        $this->assertDatabaseHas('scripts', [
            'name' => 'Shared',
            'binding_id' => $binding->id,
        ]);
    }

    /**
     * The profile as the record a script belongs to.
     */
    private function bindingOf(string $profileId): RecordReference
    {
        return RecordReference::to(Profile::class, $profileId);
    }

    public function test_somebody_but_the_creator_of_its_record_changes_it_too(): void
    {
        $this->actor();

        $dataData = CreateScriptData::new('Bound', "ON Journal.Agents.Hooks.StopRequested AS hook\n  STOP\nEND\n");

        $binding = RecordReference::to(Profile::class, $this->profile()->id);
        $script = $this->dispatch(new CreateScriptCommand(new Some($binding->toText()), $dataData));

        $this->actor();

        $changedData = UpdateScriptData::new('Renamed');

        $this->dispatch(new UpdateScriptCommand($script->id, None::create(), $changedData));

        $this->assertDatabaseHas('scripts', [
            'id' => $script->id,
            'name' => 'Renamed',
        ]);
    }
}
