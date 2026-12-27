<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Policies;

use Domain\Core\Agents\Tests\Support\AssertsRecordOwners;
use Domain\Toolkits\Mcp\Tools\ArchiveToolkitTool;
use Domain\Toolkits\Mcp\Tools\CopyToolkitTool;
use Domain\Toolkits\Mcp\Tools\UpdateToolkitTool;
use Domain\Toolkits\Policies\ToolkitEntryPolicy;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Illuminate\Support\Str;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolkitEntryPolicy::class)]
final class ToolkitEntryPolicyTest extends EngineTestCase
{
    use AssertsRecordOwners;
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->importCatalogue('two-steps');
    }

    public function test_a_toolkit_is_changed_by_its_owners_and_the_agents_below_them(): void
    {
        $this->assertPassedDown(UpdateToolkitTool::class, fn (): array => [
            'toolkit' => $this->newToolkit(),
            'version' => 1,
            'contents' => ['extra', 'demo-kit'],
        ]);
    }

    public function test_an_agent_archives_no_toolkit_of_another(): void
    {
        $this->assertRefusesStrangers(ArchiveToolkitTool::class, fn (): array => [
            'toolkit' => $this->newToolkit(),
            'version' => 1,
        ]);
    }

    public function test_an_agent_copies_the_toolkit_of_another(): void
    {
        $toolkit = $this->asActor($this->agentActor(), $this->newToolkit(...));

        $this->useToolOf(CopyToolkitTool::class, $this->agentActor(), [
            'toolkit' => $toolkit,
            'name' => 'My own',
        ])->assertHasNoErrors();
    }

    /**
     * The key of a new toolkit of who acts.
     */
    private function newToolkit(): string
    {
        return $this->createEntry(Str::lower(Str::random(8)), $this->kitValue(['extra@1']))->key;
    }
}
