<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Http\Controllers\StartPluginCheckController;
use Domain\Plugins\Jobs\RunPluginCheck;
use Domain\Plugins\Models\Plugin;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\ScansWithImage;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Bus;
use Override;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(StartPluginCheckController::class)]
final class StartPluginCheckControllerTest extends PluginPageTestCase
{
    use ScansWithImage;

    private ProjectPluginResource $choice;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $release = $this->approvedImport($this->owner, '1.0.0', ['project.read', 'checks.run', 'checks.run-image'], [
            ...self::CHECKS,
            'checker' => self::SCANNER_CHECKER,
        ]);

        $this->choice = $this->switchedOnFor($this->projectWithCheckout(), $release);

        Bus::fake([RunPluginCheck::class]);
    }

    public function test_an_owner_starts_a_check_and_goes_to_its_page(): void
    {
        $response = $this->post(route('plugins.checks.store', [$this->choice->pluginId, $this->choice->projectId]));

        $response->assertRedirect(route('plugins.checks.show', [$this->choice->pluginId, $this->runs()->sole()->id]));
        Bus::assertDispatched(RunPluginCheck::class);
    }

    public function test_a_guessed_project_and_someone_who_does_not_own_the_journal_start_nothing(): void
    {
        $this->post("/plugins/{$this->choice->pluginId}/projects/01jguessedaaaaaaaaaaaaaaaa/checks")->assertNotFound();

        $this->assertHiddenFromOthers([], [
            route('plugins.checks.store', [$this->choice->pluginId, $this->choice->projectId]),
        ]);

        $this->assertSame(0, $this->runs()->count());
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
