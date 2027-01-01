<?php

declare(strict_types=1);

namespace Domain\TestExtension\Tests;

use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Settings\Commands\UpdateSetting\UpdateSettingCommand;
use Domain\Core\Agents\Tests\Support\SeedsAccounts;
use Domain\TestExtension\Commands\RequestNotesProgram\RequestNotesProgramCommand;
use Domain\TestExtension\Data\RequestNotesProgramData;
use Domain\TestExtension\Exceptions\NotesRefused;
use Domain\TestExtension\Listeners\KeepProgramAllowance;
use Domain\TestExtension\TestExtensionDomain;
use Domain\Toolkits\Tests\Support\RequestsToolkitBuilds;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Domain\Toolkits\ToolkitsDomain;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[RequiresOptionalDomain(ToolkitsDomain::class)]
#[TestSubject(RequestNotesProgramCommand::class)]
final class RequestNotesProgramTest extends EngineTestCase
{
    use RequestsToolkitBuilds;
    use SeedsAccounts;
    use UsesTestCatalogues;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->artisan('migrate', [
            '--path' => new TestExtensionDomain()->migrations(),
            '--realpath' => true,
        ]);
    }

    public function test_it_asks_in_the_name_of_the_user_who_switched_it_on_and_not_before(): void
    {
        $this->useDockerStandIn();
        $this->holdBuilds();

        $this->observeTarget('codex');
        $this->observeTarget('claude');

        $user = $this->actor()->actorId();
        $agent = $this->agentActor()->actorId();

        $this->importCatalogue('first');

        $command = new RequestNotesProgramCommand(new RequestNotesProgramData($agent, 'demo'));

        $this->assertThrows(fn () => $this->dispatch($command), NotesRefused::class);

        $this->dispatch(new UpdateSettingCommand(KeepProgramAllowance::SETTING, true));
        $this->dispatch($command);

        $this->assertDatabaseHas('toolkit_images', [
            'program_actor_id' => $agent,
            'program_allowed_by' => $user,
        ]);

        $this->actor();

        $this->assertThrows(fn () => $this->dispatch($command), NotesRefused::class);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function extraDomains(): array
    {
        return [TestExtensionDomain::class];
    }
}
