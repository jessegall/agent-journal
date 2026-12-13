<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Data;

use App\Engine\Data\JournalData;
use App\Engine\Data\JournalDto;
use App\Engine\Data\JournalResource;
use Override;
use PhpParser\Node;
use PhpParser\Node\Stmt\Class_;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Dto;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Tools\Data\JournalBaseSwitcher;

/**
 * Every Data, Dto and Resource extends the journal's own base, JournalData, JournalDto or JournalResource, never
 * Spatie's directly; only the bases themselves do.
 *
 * @extends CodeValidator<string>
 */
final readonly class JournalBaseValidator extends CodeValidator
{
    /**
     * The journal's base for each of Spatie's bases.
     */
    public const array BASES = [
        Data::class => JournalData::class,
        Dto::class => JournalDto::class,
        Resource::class => JournalResource::class,
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'journal-base:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (self::onSpatieBasesIn($file->statements) as [$class, $base]) {
            $faults[] = "{$class->getStartLine()}\t{$class->name} extends Spatie's {$base}";
        }

        return $faults;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Extend the journal\'s base instead. Fix them all with php tools/refactor journal-bases --apply';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fixingTool(): RefactorTool
    {
        return new JournalBaseSwitcher();
    }

    /**
     * Each class that extends one of Spatie's bases directly, with the short name of that base; the journal's bases
     * themselves are left out.
     *
     * @param  array<Node>  $statements
     * @return list<array{Class_, string}>
     */
    public static function onSpatieBasesIn(array $statements): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($statements, Class_::class) as $class) {
            $base = $class->extends?->getAttribute('resolvedName', $class->extends)->toString();
            $isBase = in_array($class->namespacedName?->toString(), self::BASES, true);

            if ($base !== null && isset(self::BASES[$base]) && ! $isBase) {
                $found[] = [
                    $class,
                    substr(strrchr($base, '\\') ?: $base, 1),
                ];
            }
        }

        return $found;
    }

    // ----------[ Tests ]----------

    /**
     * A class on Spatie's Data, Dto or Resource is found; one on the journal's base passes.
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
                        'a class on Spatie\'s Data, Dto or Resource is found, one on the journal\'s base passes',
                        [
                            'tests/Fixtures/JournalBases/Shelf.php',
                        ],
                        [
                            "15\tShelfData extends Spatie's Data",
                            "23\tShelfInput extends Spatie's Dto",
                            "31\tShelfResource extends Spatie's Resource",
                        ],
                    ),
                ];
            }
        };
    }
}
