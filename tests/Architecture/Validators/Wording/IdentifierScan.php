<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use PhpParser\Node;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Every name a file's code writes, each with its line: class, method, property, constant and variable names, and the
 * short name of every class it refers to.
 *
 * @extends CodeValidator<array{line: int, name: string}>
 */
final readonly class IdentifierScan extends CodeValidator
{
    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'identifiers-1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::find($file->statements, self::isNamed(...)) as $node) {
            $name = self::nameOf($node);
            $key = "{$node->getStartLine()}:{$name}";

            if ($name !== '' && ! isset($names[$key])) {
                $names[$key] = [
                    'line' => $node->getStartLine(),
                    'name' => $name,
                ];
            }
        }

        return array_values($names);
    }

    /**
     * @param  Node  $node
     * @return bool
     */
    private static function isNamed(Node $node): bool
    {
        return $node instanceof Identifier || $node instanceof Name || $node instanceof Variable;
    }

    /**
     * @param  Node  $node
     * @return string
     */
    private static function nameOf(Node $node): string
    {
        return match (true) {
            $node instanceof Identifier => $node->toString(),
            $node instanceof Name => $node->getLast(),
            $node instanceof Variable => is_string($node->name) ? $node->name : '',
            default => '',
        };
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                    new FixtureCase('core writes no domain model name (1)', [
                        'tests/Fixtures/CoreDomainText',
                        'tests/Fixtures/CoreDomainModelNames',
                    ], [
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 5,
                            'name' => 'Support',
                        ],
                        [
                            'line' => 8,
                            'name' => 'ConversationItem',
                        ],
                        [
                            'line' => 10,
                            'name' => 'currentConversations',
                        ],
                        [
                            'line' => 10,
                            'name' => 'string',
                        ],
                        [
                            'line' => 15,
                            'name' => 'string',
                        ],
                        [
                            'line' => 15,
                            'name' => 'PRODUCT',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 6,
                            'name' => 'DomainReference',
                        ],
                        [
                            'line' => 8,
                            'name' => 'string',
                        ],
                        [
                            'line' => 8,
                            'name' => 'HANDLER',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 6,
                            'name' => 'FolderReference',
                        ],
                        [
                            'line' => 8,
                            'name' => 'string',
                        ],
                        [
                            'line' => 8,
                            'name' => 'ROOT',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 6,
                            'name' => 'DomainRecord',
                        ],
                        [
                            'line' => 8,
                            'name' => 'DomainFixtureCall',
                        ],
                        [
                            'line' => 10,
                            'name' => 'createRecord',
                        ],
                        [
                            'line' => 10,
                            'name' => 'DomainRecord',
                        ],
                        [
                            'line' => 12,
                            'name' => 'DomainRecord',
                        ],
                        [
                            'line' => 12,
                            'name' => 'create',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 5,
                            'name' => 'CoreDomainModelNames',
                        ],
                        [
                            'line' => 10,
                            'name' => 'CoreEditorPanel',
                        ],
                        [
                            'line' => 12,
                            'name' => 'currentScriptEditorBinding',
                        ],
                        [
                            'line' => 12,
                            'name' => 'string',
                        ],
                        [
                            'line' => 17,
                            'name' => 'reader',
                        ],
                        [
                            'line' => 17,
                            'name' => 'MessagePinReader',
                        ],
                        [
                            'line' => 17,
                            'name' => 'pins',
                        ],
                        [
                            'line' => 19,
                            'name' => 'pins',
                        ],
                    ]),
                    new FixtureCase('a domain model name in a core name is found (1)', [
                        'tests/Fixtures/CoreDomainText',
                        'tests/Fixtures/CoreDomainModelNames',
                    ], [
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 5,
                            'name' => 'Support',
                        ],
                        [
                            'line' => 8,
                            'name' => 'ConversationItem',
                        ],
                        [
                            'line' => 10,
                            'name' => 'currentConversations',
                        ],
                        [
                            'line' => 10,
                            'name' => 'string',
                        ],
                        [
                            'line' => 15,
                            'name' => 'string',
                        ],
                        [
                            'line' => 15,
                            'name' => 'PRODUCT',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 6,
                            'name' => 'DomainReference',
                        ],
                        [
                            'line' => 8,
                            'name' => 'string',
                        ],
                        [
                            'line' => 8,
                            'name' => 'HANDLER',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 6,
                            'name' => 'FolderReference',
                        ],
                        [
                            'line' => 8,
                            'name' => 'string',
                        ],
                        [
                            'line' => 8,
                            'name' => 'ROOT',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 6,
                            'name' => 'DomainRecord',
                        ],
                        [
                            'line' => 8,
                            'name' => 'DomainFixtureCall',
                        ],
                        [
                            'line' => 10,
                            'name' => 'createRecord',
                        ],
                        [
                            'line' => 10,
                            'name' => 'DomainRecord',
                        ],
                        [
                            'line' => 12,
                            'name' => 'DomainRecord',
                        ],
                        [
                            'line' => 12,
                            'name' => 'create',
                        ],
                        [
                            'line' => 3,
                            'name' => 'strict_types',
                        ],
                        [
                            'line' => 5,
                            'name' => 'CoreDomainModelNames',
                        ],
                        [
                            'line' => 10,
                            'name' => 'CoreEditorPanel',
                        ],
                        [
                            'line' => 12,
                            'name' => 'currentScriptEditorBinding',
                        ],
                        [
                            'line' => 12,
                            'name' => 'string',
                        ],
                        [
                            'line' => 17,
                            'name' => 'reader',
                        ],
                        [
                            'line' => 17,
                            'name' => 'MessagePinReader',
                        ],
                        [
                            'line' => 17,
                            'name' => 'pins',
                        ],
                        [
                            'line' => 19,
                            'name' => 'pins',
                        ],
                    ]),
                ];
            }
        };
    }
}
