<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Container\Container;
use Illuminate\Support\Facades\App;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\FuncCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\Enum_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DeclaredTypeReader;
use Tests\Support\ScanCache\DomainFileReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tests\Support\TimeLimits\TimeLimit;

/**
 * @extends CodeValidator<string>
 */
final readonly class HttpContainerAccessScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'http-container-access-3';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/Providers/') || str_contains($file->path, '/app/Http/Attributes/')) {
            return [];
        }

        $calls = NodeIndex::find($file->statements, self::isInjectable(...));

        return array_map(fn ($call) => $call->getStartLine()."\tInject the dependency.", $calls);
    }

    /**
     * Whether the node asks the container for what its class could take in its constructor, which an enum has none of.
     */
    private static function isInjectable(Node $node): bool
    {
        return self::callsContainer($node) && DeclaredTypeReader::enclosing($node, Enum_::class) === null;
    }

    /**
     * @param  mixed  $node
     * @return bool
     */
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
    #[Override]
    public function tests(): CodeValidatorTestCase
    {
        return new class($this) extends CodeValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new FixtureCase('direct container access is reported', ['tests/Fixtures/HttpContainerAccess/Http'], [
                        '16	Inject the dependency.',
                        '17	Inject the dependency.',
                        '18	Inject the dependency.',
                        '19	Inject the dependency.',
                    ]),
                ];
            }

            #[TimeLimit(seconds: 15, reason: 'Reads every Core and domain HTTP file.')]
            public function test_http_dependencies_are_injected(): void
            {
                $domains = DomainFileReader::domainFolders('src/Http');

                $this->assertNoResults(self::scan([app_path('Http'), ...$domains]));
            }

            public function test_direct_container_access_is_reported(): void
            {
                $fixture = 'tests/Fixtures/HttpContainerAccess/Http';
                $findings = explode("\n", self::scan([base_path($fixture)]));

                $expected = array_map(fn (int $line) => "{$fixture}/NotePage.php:{$line}", range(16, 19));
                $actual = array_map(fn (string $finding) => explode("\t", $finding, 2)[0], $findings);

                $this->assertSame(
                    $expected,
                    $actual,
                );
            }

            /**
             * @param  list<string>  $folders
             */
            private static function scan(array $folders): string
            {
                $findings = CodeValidatorRegistry::findingsInFolders(HttpContainerAccessScan::class, $folders);

                return str_replace(base_path().'/', '', self::faultLines($findings));
            }
        };
    }
}
