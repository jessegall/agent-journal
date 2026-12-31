<?php

declare(strict_types=1);

namespace Domain\Terminals\Tests\Scripts;

use Illuminate\Support\Facades\File;
use Symfony\Component\Finder\SplFileInfo;
use Symfony\Component\Yaml\Yaml;
use Tests\Support\Attributes\WalkerTest;
use Tests\Support\EngineTestCase;

/**
 * Agents, their hooks and Docker keep the ordinary place among the programs of the user: a program inherits a low one from
 * what started it, and then every tool of an agent stands at the end of the line. Only a process and a build give way.
 */
#[WalkerTest]
final class ProgramPriorityTest extends EngineTestCase
{
    /**
     * What gives a program a lower place, as a script writes it.
     */
    private const string LOWERS = '#\btaskpolicy\b|\brenice\b|\bionice\b|\bchrt\b|\bnice -n|/autogroup\b|--slice=#';

    /**
     * The scripts that may lower a place: that of a process, and those that build images.
     *
     * @var list<string>
     */
    private const array LOWERING = [
        'domain/Terminals/resources/terminal/give-way.sh',
        'installer/lib/build-in-k3s.sh',
        'scripts/lib/build.sh',
    ];

    /**
     * The scripts that may run something through the one of a process.
     *
     * @var list<string>
     */
    private const array GIVING_WAY = ['domain/Terminals/resources/terminal/run-process.sh'];

    /**
     * The folders that hold the scripts a user gets.
     *
     * @var list<string>
     */
    private const array FOLDERS = ['app', 'domain', 'installer', 'resources', 'scripts'];

    /**
     * The service whose Docker holds the containers agents work in.
     */
    private const string AGENTS = 'agent-docker';

    /**
     * The services that build images, copy projects or do long work.
     *
     * @var list<string>
     */
    private const array BUILDING = ['background', 'checks', 'copies', 'images', 'long'];

    /**
     * The weight Docker gives a container that names none.
     */
    private const int ORDINARY_WEIGHT = 1024;

    public function test_no_script_lowers_the_place_of_a_program_but_those_of_a_process_and_a_build(): void
    {
        $this->assertSame(self::LOWERING, $this->scriptsWith(self::LOWERS));
    }

    public function test_only_a_process_an_agent_starts_gives_way(): void
    {
        $this->assertSame(self::GIVING_WAY, $this->scriptsWith('#/give-way\.sh"#'));
    }

    public function test_the_containers_agents_work_in_go_before_everything_that_builds_or_copies(): void
    {
        $services = Yaml::parseFile(base_path('compose.yaml'), Yaml::PARSE_CUSTOM_TAGS)['services'];

        foreach (self::BUILDING as $building) {
            $this->assertGreaterThan(self::weightOf($services[$building]), self::weightOf($services[self::AGENTS]));
        }
    }

    /**
     * How much of a full processor the service gets beside the others.
     *
     * @param  array<string, mixed>  $service
     */
    private static function weightOf(array $service): int
    {
        return $service['cpu_shares'] ?? self::ORDINARY_WEIGHT;
    }

    /**
     * The scripts whose lines, but for comments, match the pattern, sorted.
     *
     * @return list<string>
     */
    private function scriptsWith(string $pattern): array
    {
        $files = collect(self::FOLDERS)
            ->flatMap(static fn (string $folder): array => File::allFiles(base_path($folder)))
            ->reject(static fn (SplFileInfo $file): bool => str_contains($file->getPathname(), '/tests/'))
            ->filter(static fn (SplFileInfo $file): bool => in_array($file->getExtension(), ['sh', 'plist'], true));

        return $files
            ->filter(static fn (SplFileInfo $file): bool => self::hasLineLike($file->getContents(), $pattern))
            ->map(static fn (SplFileInfo $file): string => str_replace(base_path().'/', '', $file->getPathname()))
            ->sort()
            ->values()
            ->all();
    }

    /**
     * Whether a line of the script that is no comment matches the pattern.
     */
    private static function hasLineLike(string $script, string $pattern): bool
    {
        $lines = preg_grep('/^\s*#/', explode("\n", $script), PREG_GREP_INVERT);

        return preg_grep($pattern, $lines ?: []) !== [];
    }
}
