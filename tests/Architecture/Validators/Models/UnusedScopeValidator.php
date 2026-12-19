<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Models;

use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\ClassLike;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ScopeMethodReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A model scope no code of the app or a domain calls or names in a text, such as in scopes(['faded']). A test never
 * counts. Each finding is "file:line Model::scope".
 *
 * @phpstan-type ScopeFacts array{scopes: array<string, string>, names: list<string>}
 *
 * @extends CodeValidator<ScopeFacts>
 */
final readonly class UnusedScopeValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'unused-scope:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $scopes = [];
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, ClassLike::class) as $type) {
            foreach (array_filter($type->getMethods(), ScopeMethodReader::isMarkedScope(...)) as $scope) {
                $name = $scope->name->toString();

                $scopes["{$scope->getStartLine()}\t{$type->name?->toString()}::{$name}"] = $name;
            }
        }

        foreach ([MethodCall::class, StaticCall::class] as $callType) {
            foreach (NodeIndex::findInstanceOf($file->statements, $callType) as $call) {
                $names[] = $call->name instanceof Identifier ? $call->name->toString() : null;
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, String_::class) as $text) {
            $names[] = $text->value;
        }

        return [
            [
                'scopes' => $scopes,
                'names' => array_values(array_unique(array_filter($names))),
            ],
        ];
    }

    /**
     * Every scope whose name no file calls or writes as a text.
     *
     * @param  array<string, list<ScopeFacts>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        $all = array_merge([], ...array_values($facts));
        $used = array_fill_keys(array_merge([], ...array_column($all, 'names')), true);
        $scopes = array_merge([], ...array_column($all, 'scopes'));

        return array_keys(array_filter($scopes, static fn (string $name): bool => ! isset($used[$name])));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Remove the scope, with the tests that only test it, and run php tools/refactor scope-stubs --apply; '
            .'a scope a page should have used is called there';
    }

    // ----------[ Tests ]----------

    /**
     * Every scope is called, or named where a filter applies it.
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
                        'a scope nobody uses is found; one that is called and one a filter names in a text are not',
                        ['tests/Fixtures/UnusedScopes'],
                        ["28\tBook::lost"],
                    ),
                ];
            }
        };
    }
}
