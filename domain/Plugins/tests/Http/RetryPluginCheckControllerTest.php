<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use Domain\Plugins\Enums\CheckoutScope;
use Domain\Plugins\Enums\RunReach;
use Domain\Plugins\Http\Controllers\RetryPluginCheckController;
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

#[TestSubject(RetryPluginCheckController::class)]
final class RetryPluginCheckControllerTest extends PluginPageTestCase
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

    public function test_an_ended_check_starts_again_as_a_new_one(): void
    {
        $ended = $this->checkRunOf($this->choice, [
            'state' => 'failed',
            'reason' => 'changing',
            'check_key' => 'lint',
            'reach' => RunReach::Changes,
            'checkout_scope' => CheckoutScope::Shared,
        ]);

        $response = $this->post(route('plugins.checks.retry', [$ended->plugin_id, $ended->id]));
        $again = $this->runs()->whereKeyNot($ended->id)->sole();

        $this->assertSame('lint', $again->check_key);
        $this->assertSame(RunReach::Changes, $again->reach);
        $this->assertSame(CheckoutScope::Shared, $again->checkout_scope);

        $response->assertRedirect(route('plugins.checks.show', [$ended->plugin_id, $again->id]));
    }

    public function test_a_guessed_check_and_someone_who_does_not_own_the_journal_start_nothing(): void
    {
        $ended = $this->checkRunOf($this->choice, [
            'state' => 'failed',
            'reason' => 'changing',
        ]);

        $this->post("/plugins/{$ended->plugin_id}/checks/01jguessedaaaaaaaaaaaaaaaa/retry")->assertNotFound();

        $this->assertHiddenFromOthers([], [route('plugins.checks.retry', [$ended->plugin_id, $ended->id])]);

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
