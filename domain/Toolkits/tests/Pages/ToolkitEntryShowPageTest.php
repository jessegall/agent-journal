<?php

declare(strict_types=1);

namespace Domain\Toolkits\Tests\Pages;

use App\Engine\Testing\Attributes\PageTest;
use App\Engine\Testing\EngineTestCase;
use Closure;
use Domain\Profiles\Tests\Support\SeedsProfiles;
use Domain\Toolkits\Commands\ImportToolkitCatalog\ImportToolkitCatalogCommand;
use Domain\Toolkits\Http\Filters\ToolkitListFilter;
use Domain\Toolkits\Http\Pages\ToolkitEntryShowPage;
use Domain\Toolkits\Tests\Support\SavesToolkitChoices;
use Domain\Toolkits\Tests\Support\SeedsToolkitEntries;
use Domain\Toolkits\Tests\Support\UsesTestCatalogs;
use Inertia\Testing\AssertableInertia;

#[PageTest(ToolkitEntryShowPage::class)]
final class ToolkitEntryShowPageTest extends EngineTestCase
{
    /**
     * The name the shipped catalog gives the web development toolkit.
     */
    private const string WEB_DEVELOPMENT = 'Web development';

    use SavesToolkitChoices;
    use SeedsProfiles;
    use SeedsToolkitEntries;
    use UsesTestCatalogs;

    /**
     * @return void
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->actor();

        $this->dispatch(new ImportToolkitCatalogCommand());
    }

    public function test_a_toolkit_shows_the_toolkits_in_it_and_that_the_base_has_it_all(): void
    {
        $this->get($this->addressOf('web-development'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.title', self::WEB_DEVELOPMENT)
            ->where('reader.subtitle', __('toolkits.reader.about_base'))
            ->where('reader.foldedFacts', __('toolkits.reader.details'))
            ->where('reader.fields.0.value', 'web-development')
            ->where('reader.fields.1.value', '1')
            ->where('reader.fields.2.value', __('toolkits.reader.base'))
            ->where('reader.sections.0.title', __('toolkits.reader.includes'))
            ->where('reader.sections.0.lines.0.href', $this->addressOf('javascript'))
            ->where('reader.sections.0.lines.1.line', 'curl, jq, git')
            ->where('reader.sections.1.lines.0.text', __('toolkits.reader.images_base'))
            ->missing('placement.block'));
    }

    public function test_a_toolkit_shows_its_tools_the_images_that_have_it_and_the_images_it_can_go_on(): void
    {
        $this->useDockerStandIn();
        $this->importCatalog('two-steps');
        $this->observeTarget('claude');

        $reviewer = $this->profile(['name' => 'Reviewer']);
        $writer = $this->profile(['name' => 'Writer']);

        $this->saveKits($reviewer, 0, ['demo-kit@1']);

        $this->get($this->addressOf('demo-kit'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.sections.0.title', __('toolkits.reader.tools'))
            ->has('reader.sections.1.lines', 1)
            ->where('reader.sections.1.lines.0.text', 'Reviewer')
            ->where('reader.sections.1.lines.0.href', route('toolkits.images.show', $reviewer->id))
            ->has('reader.factSections.0.lines.0.href')
            ->where('placement.block.key', 'demo-kit')
            ->where('placement.images', static fn ($images): bool => collect($images)
                ->whereIn('profileId', [$reviewer->id, $writer->id])
                ->pluck('hasToolkit', 'name')
                ->sortKeys()
                ->all() === [
                    'Reviewer' => true,
                    'Writer' => false,
                ]));
    }

    public function test_a_toolkit_is_copied_and_edited_only_when_it_was_made_here(): void
    {
        $this->createEntry('mine', 'toolkit', $this->kitValue(['python@1']));

        $this->get($this->addressOf('search'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.menu.groups.0.items', $this->hasLabels([__('toolkits.actions.copy')])));

        $this->get($this->addressOf('mine'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.subtitle', __('toolkits.reader.about_local'))
            ->where('reader.menu.groups.0.items', $this->hasLabels([
                __('toolkits.actions.copy'),
                __('toolkits.actions.edit'),
            ])));
    }

    public function test_a_tool_shows_its_check_and_links_to_its_step_and_toolkits(): void
    {
        $this->get($this->addressOf('python'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.subtitle', __('toolkits.reader.gives', ['commands' => 'python and python3']))
            ->where('reader.fields.2.value', "python -c 'import ssl, pip, sys; print(sys.version)'")
            ->where('reader.sections.0.lines.0.href', $this->addressOf('python-toolkit'))
            ->where('reader.factSections.0.lines.0.href', $this->addressOf('python-runtime'))
            ->where('filters.choices.1.isCurrent', true)
            ->where('selectedKey', $this->entryWithKey('python')->id)
            ->missing('placement.block'));
    }

    public function test_a_step_shows_its_platforms_its_recipe_and_the_tools_it_brings(): void
    {
        $this->get($this->addressOf('python-runtime'))->assertInertia(fn (AssertableInertia $page) => $page
            ->where('reader.fields.2.value', '/opt/programs/python-runtime')
            ->where('reader.fields.3.value', 'linux/amd64, linux/arm64')
            ->where('reader.fields.4.value', __('toolkits.reader.needs_nothing'))
            ->has('reader.bodyHtml')
            ->where('reader.sections.0.title', __('toolkits.reader.downloads'))
            ->has('reader.sections.0.lines', 2)
            ->has('reader.sections.1.lines', 2));
    }

    public function test_a_toolkit_that_holds_a_withdrawn_tool_still_opens_with_that_tool_unlinked(): void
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

    /**
     * Whether the items of a menu have exactly the labels, in their order.
     *
     * @param  list<string>  $labels
     * @return Closure(mixed): bool
     */
    private function hasLabels(array $labels): Closure
    {
        return static fn (mixed $items): bool => collect($items)->pluck('label')->all() === $labels;
    }
}
