<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Http;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use Domain\Plugins\Http\Controllers\GiveFindingsController;
use Domain\Plugins\Models\PluginCheckRun;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Plugins\Tests\Support\SeedsFindings;
use Domain\Tasks\Models\Task;
use Domain\Tasks\TasksDomain;
use Override;
use Tests\Support\Attributes\TestSubject;

#[RequiresOptionalDomain(TasksDomain::class)]
#[TestSubject(GiveFindingsController::class)]
final class GiveFindingsControllerTest extends PluginPageTestCase
{
    use SeedsFindings;

    private PluginCheckRun $run;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->run = $this->runWithFindings($this->choiceWithRules());
    }

    public function test_the_filter_of_the_page_and_the_picked_findings_go_to_the_agent(): void
    {
        $address = route('plugins.checks.show', [$this->run->plugin_id, $this->run->id]);
        $agents = $this->get($address)->inertiaProps();

        $this->assertArrayNotHasKey('agents', $agents);

        $picked = $this->run->findings()->where('line', 11)->sole();

        $this->from($address)->post($this->address(), [
            'title' => 'Repair one',
            'agent' => $this->agentActor()->actorId(),
            'rule' => ['inline-note'],
            'paths' => [],
            'findings' => [$picked->id],
        ])->assertRedirect($address);

        $this->assertStringContainsString('`src/Order.php`: 11', Task::query()->sole()->brief->get());
        $this->assertStringNotContainsString('Basket', Task::query()->sole()->brief->get());
    }

    public function test_a_title_and_an_agent_are_needed_and_only_an_owner_gives(): void
    {
        $this->post($this->address(), [])->assertSessionHasErrors(['title', 'agent']);

        $this->signIn($this->newActor());

        $this->post($this->address(), ['title' => 'Repair one', 'agent' => 'someone'])->assertNotFound();
        $this->assertDatabaseCount('tasks', 0);
    }

    /**
     * The address findings of the run are given at.
     */
    private function address(): string
    {
        return route('plugins.findings.give', [$this->run->plugin_id, $this->run->id]);
    }
}
