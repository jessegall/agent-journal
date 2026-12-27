<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Commands;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Commands\SaveCustomTool\SaveCustomToolCommand;
use Domain\Toolkits\Data\CustomToolData;
use Domain\Toolkits\Data\ToolDefinitionData;
use Domain\Toolkits\Data\ToolkitDefinitionData;
use Domain\Toolkits\Enums\EntryOrigin;
use Domain\Toolkits\Enums\ToolkitGroup;
use Domain\Toolkits\Exceptions\ToolkitRefused;
use Domain\Toolkits\Models\ToolkitEntry;
use Domain\Toolkits\Resources\ToolkitImageResource;
use Domain\Toolkits\Tests\Support\SeedsToolkitImages;
use Override;
use Tests\Support\Attributes\CommandTest;
use Tests\Support\EngineTestCase;

#[CommandTest(SaveCustomToolCommand::class)]
final class SaveCustomToolTest extends EngineTestCase
{
    use SeedsToolkitImages;

    private const string LINES = "RUN curl -fsSL https://example.com/kubectx -o kubectx\n && chmod +x kubectx";

    private ToolkitImageResource $image;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->image = $this->createImage('Infra');
    }

    public function test_a_new_tool_becomes_a_toolkit_under_custom_that_the_image_holds_without_a_build(): void
    {
        $this->save(CustomToolData::new('kubectx', self::LINES, 'kubectx --help'));

        $step = $this->entry('kubectx-install')->frozen();
        $tool = $this->entry('kubectx')->definition->typed();
        $toolkit = $this->entry('kubectx-toolkit');
        $kit = $toolkit->definition->typed();

        $this->assertTrue($toolkit->origin->is(EntryOrigin::Local));
        $this->assertTrue($step->runsLines());
        $this->assertSame(self::LINES, $step->stepLines());
        $this->assertInstanceOf(ToolDefinitionData::class, $tool);
        $this->assertSame(['kubectx' => 'kubectx'], $tool->programs);
        $this->assertSame(['--help'], $tool->arguments);
        $this->assertInstanceOf(ToolkitDefinitionData::class, $kit);
        $this->assertTrue($kit->group->is(ToolkitGroup::Custom));
        $this->assertSame(['kubectx-toolkit'], $this->storedImage($this->image)->toolkits);
        $this->assertTrue($this->storedImage($this->image)->build_digest->isEmpty());
    }

    public function test_an_edited_tool_saves_the_next_version_of_its_step_tool_and_toolkit(): void
    {
        $this->save(CustomToolData::new('kubectx', 'RUN apt-get install -y kubectx', 'kubectx --help'));
        $this->save(CustomToolData::new('Kube context', self::LINES, 'kubectx --version', 'kubectx-toolkit'));

        $step = $this->entry('kubectx-install');
        $tool = $this->entry('kubectx');
        $toolkit = $this->entry('kubectx-toolkit');
        $arguments = $tool->definition->typed();

        $this->assertSame([2, 2, 2], [$step->version, $tool->version, $toolkit->version]);
        $this->assertSame(self::LINES, $step->frozen()->stepLines());
        $this->assertInstanceOf(ToolDefinitionData::class, $arguments);
        $this->assertSame(['--version'], $arguments->arguments);
        $this->assertSame('Kube context', $toolkit->name);
        $this->assertSame(['kubectx-install@2'], array_keys($tool->frozen()->linkedPins()));
        $this->assertSame(['kubectx@2'], array_keys($toolkit->frozen()->linkedPins()));
        $this->assertSame(['kubectx-toolkit'], $this->storedImage($this->image)->toolkits);
    }

    public function test_a_toolkit_that_is_no_tool_written_here_is_refused(): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $data = CustomToolData::new('Search', 'RUN apt-get install -y ripgrep', 'rg --version', 'search');

        $this->assertThrows(
            fn () => $this->save($data),
            ToolkitRefused::class,
            ToolkitRefused::notCustomTool()->getMessage(),
        );
        $this->assertSame([], $this->storedImage($this->image)->toolkits);
    }

    public function test_a_new_tool_whose_command_a_tool_gives_already_is_refused(): void
    {
        $this->dispatch(new ImportToolkitCatalogueCommand());

        $data = CustomToolData::new('My jq', 'RUN apt-get install -y jq', 'jq --version');

        $this->assertThrows(fn () => $this->save($data), ToolkitRefused::class);
        $this->assertFalse(ToolkitEntry::query()->withKeys(['my-jq-install'])->exists());
    }

    /**
     * Saves the tool on the image.
     */
    private function save(CustomToolData $data): void
    {
        $this->dispatch(new SaveCustomToolCommand($this->image->id, $data));
    }

    /**
     * The entry of the key as it is stored now.
     */
    private function entry(string $key): ToolkitEntry
    {
        return ToolkitEntry::query()->withKeys([$key])->sole();
    }
}
