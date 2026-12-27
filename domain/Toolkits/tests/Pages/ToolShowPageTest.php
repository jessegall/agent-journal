<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use Domain\Toolkits\Commands\ImportToolkitCatalogue\ImportToolkitCatalogueCommand;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Http\Pages\ToolShowPage;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogues;
use Inertia\Testing\AssertableInertia;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

#[TestSubject(ToolShowPage::class)]
final class ToolShowPageTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogues;

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogueCommand());
    }

    public function test_a_tool_shows_its_probe_and_links_to_its_step_and_toolkits_beside_the_tools(): void
    {
        $python = $this->entryWithKey('python');
        $toolkitAddress = ToolkitListFilter::addressOf($this->entryWithKey('python-toolkit'));
        $stepAddress = ToolkitListFilter::addressOf($this->entryWithKey('python-runtime'));

        $this->assertSame(route('toolkits.tools.show', $python->id), ToolkitListFilter::addressOf($python));

        $this->get(route('toolkits.tools.show', $python->id))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.subtitle', __('toolkits.reader.gives', ['commands' => 'python and python3']))
            ->where('reader.fields.2.value', "python -c 'import ssl, pip, sys; print(sys.version)'")
            ->where('reader.sections.0.lines.0.href', $toolkitAddress)
            ->where('reader.factSections.0.lines.0.href', $stepAddress)
            ->where('selectedKey', $python->id));
    }
}
