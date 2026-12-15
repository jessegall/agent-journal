<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Architecture;

use Illuminate\Contracts\Queue\ShouldQueue;
use Override;
use PhpParser\Node\Stmt\Class_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A listener marked ShouldQueue: every listener runs right after the commit, so the mark promises a queue that is never
 * used. Each fault is "line<TAB>ShelfLabelListener".
 *
 * @extends CodeValidator<string>
 */
final readonly class QueuedListenerValidator extends CodeValidator
{
    /**
     * The folder every listener stands in.
     */
    private const string LISTENER_FOLDER = '\\Listeners\\';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'queued-listener:1';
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
            $isListener = str_contains($name, self::LISTENER_FOLDER) && ParsedFile::isLoadable($name);

            if ($isListener && ParsedFile::matchesType($name, ShouldQueue::class)) {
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
        return 'A listener runs right after the commit, so ShouldQueue on it is never used: drop the mark, or let the listener '
            .'queue a job that does the slow work.';
    }

    // ----------[ Tests ]----------

    /**
     * A listener marked ShouldQueue is found; a listener that queues a job and the job itself are not.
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
                        'a listener marked ShouldQueue is found; one that queues a job and the job are not',
                        [
                            'tests/Fixtures/QueuedListeners',
                        ],
                        [
                            "12\tShelfLabelListener",
                        ],
                    ),
                ];
            }
        };
    }
}
