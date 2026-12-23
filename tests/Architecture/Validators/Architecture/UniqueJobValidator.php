<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Contracts\Queue\ShouldBeUnique;
use Illuminate\Queue\Attributes\UniqueFor;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A job marked unique whose lock has no end: when the queue loses the job, no other one is ever queued. Each fault is
 * "line<TAB>CountShelvesOnce".
 *
 * @extends CodeValidator<string>
 */
final readonly class UniqueJobValidator extends CodeValidator
{
    /**
     * The property and the method Laravel reads the end of the lock from.
     */
    private const string LOCK_SECONDS = 'uniqueFor';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'unique-job:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Class_::class) as $class) {
            $name = $class->namespacedName?->toString() ?? '';

            if (! ParsedFile::isLoadable($name) || ! ParsedFile::matchesType($name, ShouldBeUnique::class)) {
                continue;
            }

            if (! self::hasLockEnd($name)) {
                $faults[] = "{$class->getStartLine()}\t{$class->name}";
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
        return 'A job marked unique needs an end to its lock, or a job the queue lost holds back the next one for ever: give it '
            .'a public int $uniqueFor in seconds, longer than it usually waits and runs.';
    }

    /**
     * Whether the job or a parent says how long its lock lasts.
     *
     * @param  class-string  $job
     */
    private static function hasLockEnd(string $job): bool
    {
        $reflection = ParsedFile::reflectionOf($job);

        return $reflection->hasProperty(self::LOCK_SECONDS)
            || $reflection->hasMethod(self::LOCK_SECONDS)
            || $reflection->findClassWithAttribute(UniqueFor::class)->isDefined();
    }

    // ----------[ Tests ]----------

    /**
     * A unique job without an end to its lock is found; one that names it in a property, a parent or an attribute is not.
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
                        'a unique job without an end to its lock is found; a property, a parent and an attribute are ends',
                        ['tests/Fixtures/UniqueJobs'],
                        ["13\tCountShelvesOnce"],
                    ),
                ];
            }
        };
    }
}
