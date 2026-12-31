<?php

declare(strict_types=1);

namespace Domain\Plugins\Tests\Support;

use Domain\Plugins\Dto\PluginToolDescription;
use Domain\Plugins\Exceptions\PluginRefused;
use Domain\Plugins\Resources\ProjectPluginResource;
use Domain\Plugins\Support\NamedFileReader;
use Domain\Plugins\Tests\Pages\PluginPageTestCase;
use Domain\Projects\Contracts\ProjectsApi;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\Attributes\TestSubject;

#[TestSubject(NamedFileReader::class)]
final class NamedFileReaderTest extends PluginPageTestCase
{
    use SeedsFindings;

    public function test_a_tool_gets_the_files_the_agent_names_and_those_of_the_projects_set_up(): void
    {
        $choice = $this->choiceWithRules();

        $this->runWithFindings($choice);

        $this->containerReads(implode("\n", [base64_encode("<?php\n"), base64_encode('{}'), '', '', '', '']));

        $files = $this->filesFor($choice, [['file' => 'src/Order.php'], 'src/Order.php']);

        $this->assertSame([
            'src/Order.php' => "<?php\n",
            'composer.json' => '{}',
        ], $files);
    }

    /**
     * @param  list<mixed>  $places
     */
    #[DataProvider('refusedPlaces')]
    public function test_a_file_no_tool_may_read_is_refused(array $places): void
    {
        $choice = $this->choiceWithRules();

        $this->runWithFindings($choice);
        $this->containerReads('');

        $this->expectException(PluginRefused::class);

        $this->filesFor($choice, $places);
    }

    /**
     * What an agent may not name.
     *
     * @return iterable<string, array{list<mixed>}>
     */
    public static function refusedPlaces(): iterable
    {
        yield 'a file with keys' => [['.env']];
        yield 'a key deeper down' => [[['file' => 'config/server.pem']]];
        yield 'a path over two lines' => [["src/A.php\n.env"]];
        yield 'one the copy does not have' => [['gone.php']];
        yield 'too many' => [['a.php', 'b.php', 'c.php', 'd.php', 'e.php', 'f.php']];
    }

    public function test_without_a_check_there_is_nothing_to_read(): void
    {
        $choice = $this->choiceWithRules();

        $this->expectExceptionMessage(__('plugins.refused.nothing_checked'));

        $this->filesFor($choice, ['src/Order.php']);
    }

    public function test_a_tool_gets_the_repository_with_its_owner_and_the_name_of_the_project(): void
    {
        $choice = $this->storedChoice($this->choiceWithRules());

        $this->app->make(ProjectsApi::class)->changeRemote($choice->project_id, 'https://github.com/acme/webshop.git');

        $names = $this->app->make(NamedFileReader::class)->projectNamesOf($choice);

        $this->assertSame('acme/webshop', $names[0]);
        $this->assertCount(2, $names);
    }

    /**
     * What a tool that reads the files under places gets for them.
     *
     * @param  ProjectPluginResource  $choice
     * @param  list<mixed>  $places
     * @return array<string, string>
     */
    private function filesFor(ProjectPluginResource $choice, array $places): array
    {
        $tool = PluginToolDescription::declared([
            'id' => 'explain',
            'title' => 'Explain',
            'description' => 'Explains a finding.',
            'input' => [
                'type' => 'object',
                'properties' => ['places' => [
                    'type' => 'array',
                    'items' => ['type' => 'string'],
                ]],
            ],
            'files' => 'places',
            'runs' => 'now',
            'command' => ['sh', 'tools/explain.sh', '{files}'],
        ], 'example');

        $reader = $this->app->make(NamedFileReader::class);

        return $reader->filesFor($this->storedChoice($choice), $tool, ['places' => $places]);
    }
}
