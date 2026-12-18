<?php

declare(strict_types=1);

namespace Tools\Refactoring\PHP\Tools\Edits;

use Override;
use PhpParser\Node\Arg;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\BinaryOp\Concat;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\InterpolatedStringPart;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\InterpolatedString;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\RefactorToolTestCase;
use Tests\Architecture\Engine\ToolFixtureCase;
use Tools\Refactoring\PHP\Support\CodebaseTree;
use Tools\Refactoring\PHP\Support\RefactorTool;
use Tools\Refactoring\PHP\Support\TreeFile;

/**
 * Hands a driver run the inbox of its chat in place of a subject: in each new CreateDriverRunCommand, each new
 * SessionSettings and each call of a test's helper that opens a run, the subject InboxSubject::of($id) becomes $id, a text
 * 'inbox:<id>' becomes '<id>', 'inbox:'.$id and "inbox:{$id}" become $id, and a named subject argument is named
 * inboxId. A value that still reads as a subject, a text with a record type or a value named for a subject, is
 * left and listed for a hand fix; any other is taken for an inbox id already. Takes no arguments:
 *
 *   php tools/refactor run-inbox-arguments [--apply]
 */
final class RunInboxArgumentWriter extends RefactorTool
{
    /**
     * The command that opens a driver run.
     */
    private const string RUN_COMMAND = 'App\\Engine\\Sessions\\Commands\\CreateDriverRun\\CreateDriverRunCommand';

    /**
     * The settings a session runs with.
     */
    private const string SESSION_SETTINGS = 'App\\Engine\\Sessions\\SessionSettings';

    /**
     * The class whose of() turns an inbox id into a subject.
     */
    private const string INBOX_SUBJECT = 'Domain\\Core\\Agents\\InboxSubject';

    /**
     * The tests' methods that open a run for their actor and the subject they are given second.
     */
    private const array RUN_HELPERS = [
        'workInRun',
        'openRun',
    ];

    /**
     * The tests' methods that open a run for the subject they are given first.
     */
    private const array SUBJECT_FIRST_HELPERS = [
        'startRun',
    ];

    /**
     * The text an inbox's subject starts with.
     */
    private const string INBOX_PREFIX = 'inbox:';

    // ----------[ Steps ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    protected function steps(): array
    {
        return [
            $this->rewriteRunCommands(...),
            $this->rewriteSessionSettings(...),
            $this->rewriteHelperCalls(...),
        ];
    }

    /**
     * Rewrites the subject of each new run command, its second argument or the one named subject.
     */
    private function rewriteRunCommands(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(New_::class, 'CreateDriverRunCommand') as [$file, $new]) {
            if (self::makes($new, self::RUN_COMMAND)) {
                $this->rewriteSubjectOf($file, $new->args, 1);
            }
        }
    }

    /**
     * Rewrites the subject of each new session settings, its sixth argument or the one named subject.
     */
    private function rewriteSessionSettings(CodebaseTree $tree): void
    {
        foreach ($tree->nodesOf(New_::class, 'SessionSettings') as [$file, $new]) {
            if (self::makes($new, self::SESSION_SETTINGS)) {
                $this->rewriteSubjectOf($file, $new->args, 5);
            }
        }
    }

    /**
     * Rewrites the subject of each call of a test's method that opens a run, at the place the method takes it.
     */
    private function rewriteHelperCalls(CodebaseTree $tree): void
    {
        $helpers = [
            ...self::RUN_HELPERS,
            ...self::SUBJECT_FIRST_HELPERS,
        ];

        foreach ($tree->nodesOf(MethodCall::class, $helpers, self::callsRunHelper(...)) as [$file, $call]) {
            $place = self::isSubjectFirst($call) ? 0 : 1;

            $this->rewriteSubjectOf($file, $call->args, $place);
        }
    }

    /**
     * Rewrites the subject among the arguments, the one at the place or the one named subject, or lists it for a hand fix.
     *
     * @param  TreeFile  $file
     * @param  array<Arg|mixed>  $arguments
     * @param  int  $place
     * @return void
     */
    private function rewriteSubjectOf(TreeFile $file, array $arguments, int $place): void
    {
        foreach ($arguments as $at => $argument) {
            if (! $argument instanceof Arg) {
                continue;
            }

            $isNamed = $argument->name instanceof Identifier && $argument->name->toString() === 'subject';

            if ($argument->name !== null && ! $isNamed) {
                continue;
            }

            if ($argument->name === null && $at !== $place) {
                continue;
            }

            $inboxId = self::inboxIdIn($argument->value);

            if ($inboxId === null && self::looksLikeSubject($argument->value)) {
                fwrite(STDERR, "by hand: {$file->path}:{$argument->getStartLine()}: a subject that names no inbox\n");
            }

            if ($inboxId === null) {
                continue;
            }

            $argument->value = $inboxId;

            if ($isNamed) {
                $argument->name = new Identifier('inboxId');
            }

            $file->markChanged();
        }
    }

    /**
     * The inbox id a subject names: the id given to InboxSubject::of, the rest of an 'inbox:' text, or what is joined
     * or written into a text after 'inbox:'; null for a subject that names no inbox that way.
     */
    private static function inboxIdIn(Expr $subject): Expr|null
    {
        $isInboxSubject = $subject instanceof StaticCall && $subject->class instanceof Name
            && CodebaseTree::resolvedNameOf($subject->class) === self::INBOX_SUBJECT
            && $subject->name instanceof Identifier && $subject->name->toString() === 'of'
            && isset($subject->args[0]) && $subject->args[0] instanceof Arg;

        if ($isInboxSubject) {
            return $subject->args[0]->value;
        }

        if ($subject instanceof String_ && str_starts_with($subject->value, self::INBOX_PREFIX)) {
            return new String_(substr($subject->value, strlen(self::INBOX_PREFIX)));
        }

        $isJoined = $subject instanceof Concat && $subject->left instanceof String_
            && $subject->left->value === self::INBOX_PREFIX;

        if ($isJoined) {
            return $subject->right;
        }

        $isInterpolated = $subject instanceof InterpolatedString && count($subject->parts) === 2
            && $subject->parts[0] instanceof InterpolatedStringPart && $subject->parts[0]->value === self::INBOX_PREFIX
            && $subject->parts[1] instanceof Expr;

        if ($isInterpolated) {
            return $subject->parts[1];
        }

        return null;
    }

    /**
     * Whether a value left as it is still reads as a subject rather than an inbox id: a text naming a record type
     * before a colon, or a variable or constant named for a subject.
     */
    private static function looksLikeSubject(Expr $value): bool
    {
        return match (true) {
            $value instanceof String_ => str_contains($value->value, ':'),
            $value instanceof Expr\Variable => is_string($value->name) && stripos($value->name, 'subject') !== false,
            $value instanceof Expr\ClassConstFetch => $value->name instanceof Identifier
                && stripos($value->name->toString(), 'subject') !== false,
            default => false,
        };
    }

    /**
     * Whether the call is of one of the tests' methods that open a run.
     */
    private static function callsRunHelper(MethodCall $call): bool
    {
        $helpers = [
            ...self::RUN_HELPERS,
            ...self::SUBJECT_FIRST_HELPERS,
        ];

        return $call->name instanceof Identifier && in_array($call->name->toString(), $helpers, true);
    }

    /**
     * Whether the call is of a method that takes the subject first.
     */
    private static function isSubjectFirst(MethodCall $call): bool
    {
        return $call->name instanceof Identifier && in_array($call->name->toString(), self::SUBJECT_FIRST_HELPERS, true);
    }

    /**
     * Whether the new makes the class.
     */
    private static function makes(New_ $new, string $class): bool
    {
        return $new->class instanceof Name && CodebaseTree::resolvedNameOf($new->class) === $class;
    }

    // ----------[ Tests ]----------

    /**
     * The tool on a test that opens runs with each kind of subject.
     */
    #[Override]
    public static function tests(): RefactorToolTestCase
    {
        return new class extends RefactorToolTestCase
        {
            /**
             * @return list<ToolFixtureCase>
             */
            #[Override]
            public function fixtures(): array
            {
                return [
                    new ToolFixtureCase(
                        'each subject that names an inbox becomes its id, and any other is left',
                        new RunInboxArgumentWriter(),
                        [
                            'tests/Fixtures/RefactorTools/RunInboxArguments/RunOpener.php',
                        ],
                    ),
                ];
            }
        };
    }
}
