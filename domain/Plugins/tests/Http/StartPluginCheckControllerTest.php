<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Http\Controllers\RetryPluginCheckController;
use Domain\Plugins\Http\Controllers\StartPluginCheckController;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Bus;
use Override;
use Tests\Support\Attributes\Tests;

#[Tests(StartPluginCheckController::class)]
#[Tests(RetryPluginCheckController::class)]
final class StartPluginCheckControllerTest extends PluginPageTestCase
{
    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run'], self::CHECKS);

        $this->choice = $this->switchedOnFor($this->projectWithCheckout(), $release);

        Bus::fake([RunPluginCheck::class]);
    }

    public function test_an_owner_starts_a_check_and_goes_to_its_page(): void
    {
        $response = $this->post(route('plugins.checks.store', [$this->choice->pluginId, $this->choice->projectId]));

        $response->assertRedirect(route('plugins.checks.show', [$this->choice->pluginId, $this->runs()->sole()->id]));
        Bus::assertDispatched(RunPluginCheck::class);
    }

    public function test_an_ended_check_starts_again_as_a_new_one(): void
    {
        $ended = $this->checkRunOf($this->choice, ['state' => 'failed', 'reason' => 'changing']);

        $response = $this->post(route('plugins.checks.retry', [$ended->plugin_id, $ended->id]));
        $again = $this->runs()->whereKeyNot($ended->id)->sole();

        $response->assertRedirect(route('plugins.checks.show', [$ended->plugin_id, $again->id]));
    }

    public function test_guessed_ids_and_someone_who_does_not_own_the_journal_start_nothing(): void
    {
        $ended = $this->checkRunOf($this->choice, ['state' => 'failed', 'reason' => 'changing']);
        $guessed = '01jguessedaaaaaaaaaaaaaaaa';

        $this->post("/plugins/{$ended->plugin_id}/projects/{$guessed}/checks")->assertNotFound();
        $this->post("/plugins/{$ended->plugin_id}/checks/{$guessed}/retry")->assertNotFound();
        $this->assertHiddenFromOthers([], [
            route('plugins.checks.store', [$this->choice->pluginId, $this->choice->projectId]),
            route('plugins.checks.retry', [$ended->plugin_id, $ended->id]),
        ]);

        $this->assertSame(1, $this->runs()->count());
    }

    /**
     * The checks of the plugin.
     *
     * @return HasMany<PluginCheckRun, Plugin>
     */
    private function runs(): HasMany
    {
        return Plugin::query()->findOrFail($this->choice->pluginId)->checkRuns();
    }
}
