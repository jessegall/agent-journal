<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use App\Bus\Contracts\CommandHandler;
use Illuminate\Support\Str;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Each domain has exactly one handler base, named for the domain in the singular plus CommandHandler, in its
 * Commands/Support folder, and every concrete handler of the domain is final readonly and extends that base directly.
 *
 * @extends ArchitectureValidator<array{domain: string, class: string, isFinal: bool, isReadOnly: bool, parent: string}>
 */
final readonly class DomainHandlerBaseValidator extends ArchitectureValidator
{
    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'domain-handler-base:1';
    }

    public function paths(): array
    {
        return [base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        $inCommands = self::regexMatch('#/domain/([^/]+)/src/Commands/#', $file->path, $location) === 1;

        if (! $inCommands) {
            return [];
        }

        $isHandler = self::regexMatch('#/src/Commands/(?!Support/)[^/]+/[^/]+Handler\.php$#', $file->path) === 1;
        $facts = [['domain' => $location[1], 'class' => '', 'isFinal' => true, 'isReadOnly' => true, 'parent' => '']];

        if (! $isHandler) {
            return $facts;
        }

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            if ($class->namespacedName === null) {
                continue;
            }

            $facts[] = [
                'domain' => $location[1],
                'class' => $class->namespacedName->toString(),
                'isFinal' => $class->isFinal(),
                'isReadOnly' => $class->isReadonly(),
                'parent' => $class->extends?->toString() ?? '',
            ];
        }

        return $facts;
    }

    public function validate(array $facts): array
    {
        $byDomain = [];

        foreach (array_merge([], ...array_values($facts)) as $fact) {
            $byDomain[$fact['domain']][] = $fact;
        }

        $faults = [];

        foreach ($byDomain as $domain => $handlers) {
            $base = "Domain\\{$domain}\\Commands\\Support\\".Str::singular($domain).'CommandHandler';

            if (! self::isHandlerBase($base)) {
                $faults[] = "{$domain} has no abstract {$base} implementing CommandHandler";

                continue;
            }

            foreach ($handlers as $handler) {
                if ($handler['class'] === '') {
                    continue;
                }

                $isRight = $handler['isFinal'] && $handler['isReadOnly'] && $handler['parent'] === $base;

                if (! $isRight) {
                    $faults[] = "{$handler['class']} must be final readonly and extend {$base} directly";
                }
            }
        }

        return $faults;
    }

    public function message(): string
    {
        return 'Give each domain one abstract handler base; make every handler final readonly extending it directly.';
    }

    private static function isHandlerBase(string $base): bool
    {
        return ParsedFile::isExistingClass($base)
            && ParsedFile::reflectionOf($base)->isAbstract()
            && ParsedFile::extendsType($base, CommandHandler::class);
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [
                    new FixtureCase(
                        'a domain with a handler and no handler base is found',
                        ['tests/Fixtures/DomainHandlerBaseValidator/Missing'],
                        ['Planted has no abstract Domain\\Planted\\Commands\\Support\\PlantedCommandHandler implementing CommandHandler'],
                    ),
                    new FixtureCase(
                        'a handler that is not final readonly is found',
                        ['tests/Fixtures/DomainHandlerBaseValidator/Wrong'],
                        ['Tests\\Fixtures\\DomainHandlerBaseValidator\\Wrong\\PlantHandler must be final readonly and extend Domain\\Comments\\Commands\\Support\\CommentCommandHandler directly'],
                    ),
                    new FixtureCase(
                        'a final readonly handler extending its base directly passes',
                        ['tests/Fixtures/DomainHandlerBaseValidator/Right'],
                        [],
                    ),
                ];
            }
        };
    }
}
