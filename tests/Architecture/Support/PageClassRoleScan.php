<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Http\Pages\PageObject;
use App\Support\Resolver\Contracts\Resolver;
use PhpParser\Node\Stmt\Class_;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Resource;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;
use Throwable;
use Tests\Architecture\Engine\FixtureCase;

/**
 * @extends ArchitectureValidator<string>
 */
final readonly class PageClassRoleScan extends ArchitectureValidator
{
    /** @var list<class-string> */
    private const array PAGE_CLASSES = [PageObject::class, Resolver::class, Data::class, Resource::class, Throwable::class];

    public function key(): string
    {
        return 'page-class-role';
    }

    public function collect(ParsedFile $file): array
    {
        $findings = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString();

            if ($name !== null && ! array_any(self::PAGE_CLASSES, fn (string $base) => ParsedFile::matchesType($name, $base))) {
                $findings[] = $class->getStartLine()."\tMove {$name} beside the code it supports.";
            }
        }

        return $findings;
    }
    /**
     * @return list<FixtureCase>
     */
    public function fixtureCases(): array
    {
        return [new FixtureCase('a formatter is reported and a data class is allowed', ['tests/Fixtures/PageClassRoles'], ['7	Move Tests\Fixtures\PageClassRoles\NoteFormatter beside the code it supports.'])];
    }
}
