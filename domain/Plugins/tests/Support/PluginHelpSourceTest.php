<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use App\Engine\Help\HelpLibrary;
use App\Http\Help\HelpToolBuilder;
use App\Mcp\ToolGroupCollector;
use Domain\Plugins\Support\PluginHelpSource;
use Illuminate\Filesystem\Filesystem;
use Override;
use Tests\Support\Attributes\TestSubject;
use Tests\Support\EngineTestCase;

/**
 * A plugin that is on brings the Markdown files of its help folder, and its tools under its own name.
 */
#[TestSubject(PluginHelpSource::class)]
final class PluginHelpSourceTest extends EngineTestCase
{
    use SeedsImportedReleases;

    private const string PROJECT = '01JPR0JECTAAAAAAAAAAAAAAAA';

    private const string VERSION = '2.0.0';

    private const array TOOL = [
        'id' => 'count',
        'title' => 'Count words',
        'description' => 'Counts the words of a text.',
        'input' => [
            'type' => 'object',
            'properties' => ['text' => ['type' => 'string']],
            'required' => ['text'],
        ],
        'runs' => 'now',
        'command' => ['sh', 'tools/count.sh', '{input}'],
    ];

    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $owner = $this->journalOwner();

        $this->useImportedReleases($owner->actorId());

        $folder = "{$this->importsRoot}/imports/".self::VERSION.'/help';
        $disk = new Filesystem();

        $disk->ensureDirectoryExists($folder);

        $disk->put("{$folder}/counting.md", "# Counting words\n\nLets an agent count.\n\nFill in {{ nothing.known }}.\n");

        $release = $this->approvedImport($owner, self::VERSION, ['project.read', 'tools.run'], [
            'manifestVersion' => 2,
            'files' => ['skills/imported.md', 'help/counting.md'],
            'tools' => [self::TOOL],
        ]);

        $this->switchedOn($owner, $release, self::PROJECT);

        $this->actingAs($owner);
    }

    #[Override]
    protected function tearDown(): void
    {
        $this->forgetImportedReleases();

        parent::tearDown();
    }

    public function test_the_files_in_the_help_folder_of_a_plugin_are_pages_under_its_name(): void
    {
        $subject = $this->app->make(HelpLibrary::class)->subjectOf('plugin-'.self::IMPORTED_KEY)->get();

        $this->assertSame(['Counting words'], array_column($subject->pages, 'title'));
        $this->assertStringNotContainsString('{{', $subject->pages[0]->text);

        $this->get('/help/subjects/plugin-'.self::IMPORTED_KEY.'/counting')->assertOk();
    }

    public function test_the_tools_of_a_plugin_stand_under_the_plugin(): void
    {
        $name = self::IMPORTED_KEY.'_count';
        $group = $this->app->make(ToolGroupCollector::class)->groupWith($name)->get();
        $page = $this->app->make(HelpToolBuilder::class)->toolNamed($name)->get();

        $this->assertSame('plugin-'.self::IMPORTED_KEY, $group->key);
        $this->assertSame(['text'], array_column($page->fields, 'name'));
        $this->assertSame('Counting words', $page->related[0]->label);
    }
}
