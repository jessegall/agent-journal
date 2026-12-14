<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Name;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Domains\ApiCommandWriter;

/**
 * A domain that builds another domain's command or event: a domain dispatches only its own commands and raises only its
 * own events, and reaches another domain through its API, which builds or dispatches that domain's own commands. Each
 * fault is "line<TAB>Domain builds Other's Class".
 *
 * @extends CodeValidator<string>
 */
final readonly class ForeignMessageValidator extends CodeValidator
{
    /**
     * The domain a class belongs to, as its first group: Domain\<Name> or Domain\Core\<Name>, also inside a fixture's
     * namespace.
     */
    private const string DOMAIN_NAMESPACE = '/(?:^|\\\\)Domain\\\\(?:Core\\\\)?([A-Z][A-Za-z]*)(?:\\\\|$)/';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'foreign-message:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch('#/domain/(?:Core/)?\w+/tests/#', $file->path) === 1) {
            return [];
        }

        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $class) {
            $domain = self::domainOf($class->namespacedName?->toString() ?? '');

            if ($domain === '') {
                continue;
            }

            foreach (NodeIndex::findInstanceOf($class, New_::class) as $new) {
                $built = $new->class instanceof Name ? DomainDependencyReader::fullNameOf($new->class) : '';
                $builtDomain = self::domainOf($built);

                if ($builtDomain !== '' && $builtDomain !== $domain && self::isMessage($built)) {
                    $faults[] = "{$new->getStartLine()}\t{$domain} builds {$builtDomain}'s ".class_basename($built);
                }
            }
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'A domain builds only its own commands and events: yield the command the other domain\'s API builds, or '
            .'call the API method that dispatches it. Route them all with php tools/refactor api-commands --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new ApiCommandWriter();
    }

    /**
     * Whether the class is a command or an event.
     */
    private static function isMessage(string $className): bool
    {
        return str_ends_with($className, 'Command') || str_contains($className, '\\Events\\');
    }

    /**
     * The domain of a full class name, empty outside every domain.
     */
    private static function domainOf(string $className): string
    {
        if (self::regexMatch(self::DOMAIN_NAMESPACE, $className, $matches) === 1) {
            return $matches[1];
        }

        return '';
    }

    // ----------[ Tests ]----------

    /**
     * A domain building another domain's command is found, and the command that domain's API builds is not.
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
                    new FixtureCase(
                        'another domain\'s command built by hand is found, and one its API builds and one of its own are not',
                        [
                            'tests/Fixtures/ForeignMessages',
                        ],
                        [
                            "17\tShades builds Lamps's LightLampCommand",
                        ],
                    ),
                ];
            }
        };
    }
}
