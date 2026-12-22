<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\CreateCustomTool\CreateCustomToolCommand;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Data\CreateCustomToolData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitDefinitionData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\ToolkitGroup;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(CreateCustomToolCommand::class)]
final class CreateCustomToolTest extends EngineTestCase
{
    public function test_a_custom_tool_becomes_a_step_of_its_lines_a_tool_and_a_toolkit_under_custom(): void
    {
        $this->actor();

        $lines = "RUN curl -fsSL https://example.com/kubectx -o /usr/local/bin/kubectx \\\n && chmod +x kubectx";
        $data = CreateCustomToolData::new('kubectx', $lines, 'kubectx --help');

        $toolkit = $this->dispatch(new CreateCustomToolCommand($data));

        $step = ToolkitEntry::query()->withKeys(['kubectx-install'])->sole()->frozen();
        $tool = ToolkitEntry::query()->withKeys(['kubectx'])->sole()->definition->typed();
        $kit = ToolkitEntry::query()->withKeys([$toolkit->key])->sole()->definition->typed();

        $this->assertTrue($toolkit->origin->is(EntryOrigin::Local));
        $this->assertSame('kubectx-toolkit', $toolkit->key);
        $this->assertTrue($step->runsLines());
        $this->assertSame($lines, $step->stepLines());
        $this->assertInstanceOf(ToolDefinitionData::class, $tool);
        $this->assertSame(['kubectx' => 'kubectx'], $tool->programs);
        $this->assertSame(['--help'], $tool->arguments);
        $this->assertInstanceOf(ToolkitDefinitionData::class, $kit);
        $this->assertTrue($kit->group->is(ToolkitGroup::Custom));
    }

    public function test_a_custom_tool_whose_command_a_tool_gives_already_is_refused(): void
    {
        $this->actor();
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $data = CreateCustomToolData::new('My jq', 'RUN apt-get install -y jq', 'jq --version');

        $this->assertThrows(fn () => $this->dispatch(new CreateCustomToolCommand($data)), ToolkitRefused::class);
        $this->assertFalse(ToolkitEntry::query()->withKeys(['my-jq-install'])->exists());
    }
}
