<?php

declare(strict_types=1);

namespace Domain\Integrations\Tests\Support;

use App\Engine\Testing\Attributes\Tests;
use App\Engine\Testing\EngineTestCase;
use Domain\Integrations\Data\ManifestDiagnosticData;
use Domain\Integrations\Enums\ManifestProblem;
use Domain\Integrations\IntegrationRegistry;
use Domain\Integrations\Support\IntegrationManifestReader;
use Illuminate\Filesystem\Filesystem;
use Override;

#[Tests(IntegrationManifestReader::class)]
final class IntegrationManifestReaderTest extends EngineTestCase
{
    private string $folder;

    private Filesystem $files;

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function setUp(): void
    {
        parent::setUp();

        $this->files = new Filesystem();
        $this->folder = storage_path('framework/testing/manifests-'.uniqid());

        $this->files->ensureDirectoryExists($this->folder);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function tearDown(): void
    {
        $this->files->deleteDirectory($this->folder);

        parent::tearDown();
    }

    public function test_the_shipped_github_file_offers_github_and_its_project_flow(): void
    {
        $reading = $this->app->make(IntegrationManifestReader::class)->readFolder(IntegrationRegistry::FOLDER);

        $this->assertSame(['github', 'linear'], array_keys($reading->services));
        $this->assertSame([], $reading->diagnostics);
        $this->assertTrue($reading->services['github']->offersProjects());
        $this->assertFalse($reading->services['linear']->offersProjects());
    }

    public function test_the_shipped_github_file_grants_exactly_what_existing_accounts_were_upgraded_to(): void
    {
        $frozen = '[2,"github","api.github.com",'
            .'{"format":"bearer_get","identity":"/user","subject":"id","login":"login","cli":true},'
            .'"github_project"]';

        $reading = $this->app->make(IntegrationManifestReader::class)->readFolder(IntegrationRegistry::FOLDER);

        $this->assertSame(hash('sha256', $frozen), $reading->services['github']->connectionHash());
    }

    public function test_each_broken_file_is_left_out_with_its_field_and_problem_while_github_stays(): void
    {
        $github = $this->github();
        $nested = $github;

        $nested['signIn']['fromat'] = 'bearer_get';

        $wrongType = $github;

        $wrongType['tools'] = (object) [];

        $version = $github;

        $version['version'] = 3;

        $this->write('github.json', json_encode($github, JSON_THROW_ON_ERROR));
        $this->write('trailing.json', '{"version": 2,}');
        $this->write('escaped.json', '{"host": "a", "ho\u0073t": "b"}');
        $this->write('repeated.json', '{"host": "a", "host": "b"}');
        $this->write('nested.json', json_encode($nested, JSON_THROW_ON_ERROR));
        $this->write('typed.json', json_encode($wrongType, JSON_THROW_ON_ERROR));
        $this->write('versioned.json', json_encode($version, JSON_THROW_ON_ERROR));
        $this->write('other.json', json_encode([...$github, 'key' => 'atlas'], JSON_THROW_ON_ERROR));
        $this->write('atlas.json', json_encode([...$github, 'key' => 'atlas'], JSON_THROW_ON_ERROR));
        $this->write('Bad Name.json', '{}');

        $reading = $this->app->make(IntegrationManifestReader::class)->readFolder($this->folder);
        $found = array_map(self::summaryOf(...), $reading->diagnostics);

        sort($found);

        $this->assertSame(['github'], array_keys($reading->services));

        $this->assertSame([
            'Bad Name.json file file_name',
            'atlas.json signIn.cli invalid_value',
            'escaped.json document escaped_name',
            'nested.json signIn.fromat unknown_name',
            'other.json key file_name',
            'repeated.json host repeated_name',
            'trailing.json document syntax',
            'typed.json tools wrong_type',
            'versioned.json version invalid_value',
        ], $found);
    }

    public function test_a_read_that_stands_twice_reads_from_another_kind_of_address_or_is_not_declared_is_refused(): void
    {
        $github = $this->github();
        $read = $github['tools'][0];

        $twice = [
            ...$github,
            'tools' => [
                $read,
                $read,
            ],
        ];

        $address = [
            ...$github,
            'tools' => [
                [
                    ...$read,
                    'source' => 'https://example.com/repos',
                ],
            ],
        ];

        $unknown = [
            ...$github,
            'pages' => [
                ...$github['pages'],
                'lists' => [
                    'issues',
                ],
            ],
        ];

        $found = [];

        foreach ([
            $twice,
            $address,
            $unknown,
        ] as $broken) {
            $this->write('github.json', json_encode($broken, JSON_THROW_ON_ERROR));

            $reading = $this->app->make(IntegrationManifestReader::class)->readFolder($this->folder);

            $this->assertSame([], $reading->services);

            $found[] = self::summaryOf($reading->diagnostics[0]);
        }

        $this->assertSame([
            'github.json tools.1.key repeated_name',
            'github.json tools.0.source invalid_value',
            'github.json pages.lists.0 unknown_name',
        ], $found);
    }

    public function test_a_third_service_works_from_one_file_but_never_takes_githubs_command_line_or_projects(): void
    {
        $linear = json_decode($this->files->get(IntegrationRegistry::FOLDER.'/linear.json'), true);

        $atlas = [
            ...$linear,
            'key' => 'atlas',
            'name' => 'Atlas',
            'host' => 'api.atlas.example',
        ];

        $commandLine = [
            ...$atlas,
            'key' => 'beacon',
            'signIn' => [
                ...$atlas['signIn'],
                'cli' => true,
            ],
        ];

        $projects = [
            ...$atlas,
            'key' => 'cobalt',
            'pages' => [
                ...$atlas['pages'],
                'connect' => 'github_project',
            ],
        ];

        $this->write('atlas.json', json_encode($atlas, JSON_THROW_ON_ERROR));
        $this->write('beacon.json', json_encode($commandLine, JSON_THROW_ON_ERROR));
        $this->write('cobalt.json', json_encode($projects, JSON_THROW_ON_ERROR));

        $reading = $this->app->make(IntegrationManifestReader::class)->readFolder($this->folder);
        $found = array_map(self::summaryOf(...), $reading->diagnostics);

        sort($found);

        $this->assertSame(['atlas'], array_keys($reading->services));
        $this->assertSame(['atlas.issues'], $reading->services['atlas']->operations());
        $this->assertSame(['beacon.json signIn.cli invalid_value', 'cobalt.json pages.connect invalid_value'], $found);
    }

    public function test_a_github_file_that_signs_in_another_way_is_left_out(): void
    {
        $github = $this->github();

        $github['host'] = 'api.example.com';

        $this->write('github.json', json_encode($github, JSON_THROW_ON_ERROR));

        $reading = $this->app->make(IntegrationManifestReader::class)->readFolder($this->folder);

        $this->assertSame([], $reading->services);
        $this->assertSame(['github.json signIn github_sign_in'], array_map(self::summaryOf(...), $reading->diagnostics));
    }

    public function test_an_empty_folder_offers_nothing_and_a_missing_or_crowded_one_says_so(): void
    {
        $reader = $this->app->make(IntegrationManifestReader::class);

        $this->assertSame([], $reader->readFolder($this->folder)->diagnostics);

        $missing = $reader->readFolder($this->folder.'/gone');

        $this->assertSame(ManifestProblem::FolderUnreadable, $missing->diagnostics[0]->problem);

        foreach (range(1, IntegrationManifestReader::FILE_LIMIT + 1) as $number) {
            $this->write("service{$number}.json", '{}');
        }

        $crowded = $reader->readFolder($this->folder);

        $this->assertSame([], $crowded->services);
        $this->assertSame(ManifestProblem::TooMany, $crowded->diagnostics[0]->problem);
    }

    public function test_without_a_checked_github_file_the_github_way_to_add_a_project_is_not_offered(): void
    {
        $this->write('github.json', '{"version": 2,}');

        $registry = new IntegrationRegistry($this->app->make(IntegrationManifestReader::class), $this->folder);

        $this->assertFalse($registry->offersGithubProjects());

        $shipped = new IntegrationRegistry($this->app->make(IntegrationManifestReader::class));

        $this->assertTrue($shipped->offersGithubProjects());
    }

    /**
     * The shipped GitHub service file's values.
     *
     * @return array<string, mixed>
     */
    private function github(): array
    {
        return json_decode($this->files->get(IntegrationRegistry::FOLDER.'/github.json'), true);
    }

    /**
     * Writes a file into the folder.
     */
    private function write(string $name, string $text): void
    {
        $this->files->put("{$this->folder}/{$name}", $text);
    }

    /**
     * The file, field and problem of the diagnostic on one line.
     */
    private static function summaryOf(ManifestDiagnosticData $diagnostic): string
    {
        return "{$diagnostic->file} {$diagnostic->field} {$diagnostic->problem->value}";
    }
}
