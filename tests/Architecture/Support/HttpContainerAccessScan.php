<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;
use Tests\Deprecated\Support\TimeLimits\TimeLimit;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class HttpContainerAccessScan extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'http-container-access';
    }

    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/Providers/') || str_ends_with($file->path, '/app/Deprecated/Http/Attributes/DataResolver.php')) {
            return [];
        }

        $calls = NodeIndex::find($file->statements, self::callsContainer(...));

        return array_map(fn ($call) => $call->getStartLine()."\tInject the dependency.", $calls);
    }

    private static function callsContainer(mixed $node): bool
    {
        if ($node instanceof FuncCall && $node->name instanceof Name) {
            return in_array($node->name->getLast(), ['app', 'resolve'], true);
        }

        if (! $node instanceof StaticCall || ! $node->class instanceof Name || ! $node->name instanceof Identifier) {
            return false;
        }

        $class = $node->class->toString();
        $method = $node->name->toString();

        return ($class === Container::class && $method === 'getInstance')
            || ($class === App::class && in_array($method, ['make', 'makeWith', 'get', 'resolve', 'call'], true));
    }

    // ----------[ Tests ]----------

    /**
     * The rule's own tests.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [new FixtureCase('direct container access is reported', ['tests/Deprecated/Fixtures/HttpContainerAccess/Http'], ['16	Inject the dependency.', '17	Inject the dependency.', '18	Inject the dependency.', '19	Inject the dependency.'])];
            }

            #[TimeLimit(seconds: 15, reason: 'Reads every Core and domain HTTP file.')]
            public function test_http_dependencies_are_injected(): void
            {
                $domains = DomainFileReader::domainFolders('src/Http');

                $this->assertNoResults(self::scan([app_path('Http'), ...$domains]));
            }

            public function test_direct_container_access_is_reported(): void
            {
                $fixture = 'tests/Deprecated/Fixtures/HttpContainerAccess/Http';
                $findings = explode("\n", self::scan([base_path($fixture)]));

                $expected = array_map(fn (int $line) => "{$fixture}/NotePage.php:{$line}", range(16, 19));
                $actual = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], $findings);
                $this->assertSame(
                    $expected,
                    $actual,
                );
            }

            /** @param list<string> $folders */
            private static function scan(array $folders): string
            {
                $findings = ArchitectureTester::findingsInFolders(HttpContainerAccessScan::class, $folders);

                return str_replace(base_path().'/', '', self::faultLines($findings));
            }
        };
    }
}
