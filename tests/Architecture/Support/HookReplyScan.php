<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Drivers\Hooks\Contracts\HookResponder;
use App\Engine\Reflection\Reflector;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Stmt;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Where a class makes a hook answer, read from the syntax tree: a decision built (Decision::allow, deny, rewrite or
 * delegate), or a message line, context line or hook answer made. Each finding is "<line> <class> <what>"; the test
 * then refuses each class that is no HookDecider.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class HookReplyScan extends ArchitectureValidator
{
    private const array DECISIONS = ['allow', 'deny', 'rewrite', 'delegate'];

    private const array REPLY_PIECES = ['MessageLine', 'ContextLine', 'HookAnswer'];

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'hook-answers-2';
    }

    public function collect(ParsedFile $file): array
    {
        $results = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Stmt\ClassLike::class) as $class) {
            $name = (string) $class->namespacedName?->toString();

            foreach (NodeIndex::find($class->stmts, fn (Node $node) => self::madeReply($node) !== null) as $node) {
                $results[] = "{$node->getStartLine()} {$name} ".self::madeReply($node);
            }
        }

        return $results;
    }

    private static function madeReply(Node $node): string|null
    {
        if (
            $node instanceof Expr\StaticCall
            && $node->class instanceof Node\Name
            && $node->class->getLast() === 'StateReplyDecision'
            && $node->name instanceof Node\Identifier
            && in_array($node->name->toString(), self::DECISIONS, true)
        ) {
            return "builds Decision::{$node->name->toString()}";
        }

        if ($node instanceof Expr\New_ && $node->class instanceof Node\Name) {
            $made = $node->class->getLast();

            return in_array($made, self::REPLY_PIECES, true) ? "makes a {$made}" : null;
        }

        return null;
    }

    // ----------[ Tests ]----------

    /**
     * Only a HookResponder makes a hook answer: every state is one, and so is each step of the answer that gates or
     * replaces what the states answered. Any other class that builds a decision, a message or context line or a hook
     * answer is refused, read from the syntax tree; changing an answer takes the decider itself (HookAnswer::replacedBy).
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
                return [new FixtureCase('a class that makes a reply without being a responder is named', ['tests/Deprecated/Fixtures/HookResponders/UndeclaredResponder.php', 'tests/Deprecated/Fixtures/HookResponders'], ['17 Tests\Fixtures\HookResponders\UndeclaredResponder builds Decision::deny', '20 Tests\Fixtures\HookResponders\DeclaredResponder makes a MessageLine', '20 Tests\Fixtures\HookResponders\RequiresResponder builds Decision::deny'])];
            }

            public function test_only_a_hook_responder_makes_a_hook_reply(): void
            {
                $folders = [base_path('app'), ...DomainFileReader::domainCode()];

                $this->assertNoResults($this->undeclaredIn($folders));
            }

            public function test_a_class_that_makes_a_reply_without_being_a_responder_is_named(): void
            {
                $this->assertSame(
                    [
                        'tests/Deprecated/Fixtures/HookResponders/UndeclaredResponder.php:17',
                    ],
                    self::locationsOf($this->undeclaredIn([base_path('tests/Deprecated/Fixtures/HookResponders')])),
                );
            }

            /**
             * @param  list<string>  $folders
             * @return list<string>
             */
            private function undeclaredIn(array $folders): array
            {
                $faults = [];

                foreach (ArchitectureTester::findingsInFolders(HookReplyScan::class, $folders) as $path => $found) {
                    foreach ($found as $result) {
                        [$line, $class, $what] = explode(' ', $result, 3);

                        if (! self::isResponder($class)) {
                            $faults[] = substr($path, strlen(base_path()) + 1).":{$line} {$class} {$what}";
                        }
                    }
                }

                sort($faults);

                return $faults;
            }

            /**
             * A class that is a HookResponder, or a trait that only such a class may use.
             */
            private static function isResponder(string $class): bool
            {
                $type = Reflector::find($class);

                if ($type->isDefined() && $type->get()->isTrait()) {
                    $comment = $type->get()->documentationComment()->getOrElse('');

                    return preg_match('/@phpstan-require-implements\s+HookResponder\b/', $comment) === 1;
                }

                return Reflector::exists($class) && Reflector::of($class)->is(HookResponder::class);
            }
        };
    }
}
