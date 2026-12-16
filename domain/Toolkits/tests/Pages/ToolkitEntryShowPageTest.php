<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Http\Pages\ToolkitEntryShowPage;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Inertia\Testing\AssertableInertia;

#[PageTest(ToolkitEntryShowPage::class)]
final class ToolkitEntryShowPageTest extends EngineTestCase
{
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();
        $this->dispatch(new ImportToolkitCatalogCommand());
    }

    public function test_web_development_shows_each_tool_once_with_the_kit_it_comes_from_and_links_to_those_kits(): void
    {
        $this->get($this->addressOf('web-development'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', 'Web development')
            ->where('reader.meta', 'web-development · version 1')
            ->where('reader.state.label', __('toolkits.sections.disabled'))
            ->where('reader.fields.1.value', trans_choice('toolkits.reader.tools_direct', 0, ['total' => 6]))
            ->has('reader.sections.0.lines', 6)
            ->where('reader.sections.0.lines', fn ($lines): bool => collect($lines)->contains([
                'text' => 'jq',
                'line' => 'jq · agent-base · from Web basics',
                'href' => $this->addressOf('jq'),
            ]))
            ->where('reader.sections.1.title', __('toolkits.reader.includes'))
            ->where('reader.sections.1.lines.0.href', $this->addressOf('javascript'))
            ->where('reader.sections.1.lines.1.href', $this->addressOf('web-basics')));
    }

    public function test_a_tool_shows_its_programs_and_check_and_links_to_its_step_and_kits(): void
    {
        $this->get($this->addressOf('python'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.1.value', 'python, python3')
            ->where('reader.fields.2.value', "python -c 'import ssl, pip, sys; print(sys.version)'")
            ->where('reader.sections.0.lines.0.href', $this->addressOf('python-runtime'))
            ->where('reader.sections.1.lines.0.href', $this->addressOf('python-toolkit'))
            ->where('filters.choices.1.isCurrent', true)
            ->where('selectedKey', $this->entryWithKey('python')->id));
    }

    public function test_a_step_shows_its_platforms_its_recipe_and_the_tools_and_kits_that_use_it(): void
    {
        $this->get($this->addressOf('python-runtime'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.1.value', '/opt/programs/python-runtime')
            ->where('reader.fields.2.value', 'linux/amd64, linux/arm64')
            ->where('reader.fields.3.value', __('toolkits.reader.needs_nothing'))
            ->has('reader.bodyHtml')
            ->where('reader.sections.0.title', __('toolkits.reader.downloads'))
            ->has('reader.sections.0.lines', 2)
            ->has('reader.sections.1.lines', 2)
            ->where('reader.sections.2.lines.0.href', $this->addressOf('python-toolkit')));
    }

    public function test_a_step_whose_programs_the_agent_already_has_shows_no_recipe_and_names_the_kit_between(): void
    {
        $this->get($this->addressOf('agent-base'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.1.value', __('toolkits.summary.base'))
            ->where('reader.sections.1.lines', fn ($lines): bool => collect($lines)->pluck('line', 'text')->all() === [
                'JavaScript' => 'javascript',
                'Web basics' => 'web-basics',
                'Web development' => 'web-development · through Web basics, JavaScript',
            ]));
    }

    public function test_a_kit_that_holds_a_withdrawn_tool_still_opens_with_that_tool_unlinked(): void
    {
        $this->importCatalog('two-steps');
        $this->createEntry('mine', 'toolkit', $this->kitValue(['extra@1']));
        $this->importCatalog('first');

        $this->get($this->addressOf('mine'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.lines.0.text', 'Extra')
            ->missing('reader.sections.0.lines.0.href'));
    }

    public function test_an_entry_that_is_not_in_the_catalogue_is_not_found(): void
    {
        $this->importCatalog('first');

        $this->withExceptionHandling()->get($this->addressOf('search'))->assertNotFound();
    }

    /**
     * The address of the entry of the key.
     */
    private function addressOf(string $key): string
    {
        return ToolkitListFilter::addressOf($this->entryWithKey($key));
    }
}
