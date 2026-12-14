<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorRegistry;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/** @extends CodeValidator<int> */
final readonly class InboxOwnershipScan extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'inbox-ownership-2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $nodes = NodeIndex::find($file->statements, self::namesOwnership(...));
        $lines = array_map(fn (Node $node) => $node->getStartLine(), $nodes);

        return array_values(array_unique($lines));
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function namesOwnership(Node $node): bool
    {
        $name = match (true) {
            $node instanceof Name => $node->getLast(),
            $node instanceof Identifier => $node->name,
            $node instanceof String_ => $node->value,
            $node instanceof Variable && is_string($node->name) => $node->name,
            default => '',
        };

        $words = self::regexReplace('/(?<=[a-z])(?=[A-Z])/', ' ', $name);

        return self::regexMatch('/(?:^|[^a-z])(?:personal|default|owner|agent|user)(?:$|[^a-z])/i', $words) === 1;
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
                    new FixtureCase('actor specific names are found and the label passes', ['tests/Fixtures/InboxOwnership/InboxName.php'], [
                        9,
                        11,
                    ]),
                ];
            }

            public function test_inboxes_do_not_name_an_owner_or_an_actors_default(): void
            {
                $folders = [
                    base_path('domain/Core/Inboxes/src/Models'),
                    base_path('domain/Core/Inboxes/src/Commands'),
                ];

                $found = [];

                foreach (CodeValidatorRegistry::findingsInFolders(InboxOwnershipScan::class, $folders) as $path => $lines) {
                    foreach ($lines as $line) {
                        $found[] = "{$path}:{$line}";
                    }
                }

                $this->assertNoResults($found);
            }

            public function test_actor_specific_names_are_found_and_the_label_passes(): void
            {
                $fixture = base_path('tests/Fixtures/InboxOwnership/InboxName.php');

                $actual = CodeValidatorRegistry::findingsByFile(InboxOwnershipScan::class, [$fixture]);

                $this->assertSame(
                    [
                        $fixture => [
                            9,
                            11,
                        ],
                    ],
                    $actual,
                );
            }
        };
    }
}
