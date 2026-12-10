<?php

declare(strict_types=1);

namespace Tests\Architecture\Support;

use App\Deprecated\Actors\ActorReference;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\ArchitectureTester;
use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\DomainFileReader;
use Tests\Deprecated\Support\ScanCache\NodeIndex;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Every ActorReference::of given a value declared to be an ActorReference: a reference passed to it only comes back as
 * a copy of itself, so the reference is used as it is.
 *
 * @extends ArchitectureValidator<array{line: int}>
 */
final readonly class ActorReferenceCopyScan extends ArchitectureValidator
{
    private DeclaredTypeReader $types;

    // ----------[ Rule ]----------

    public function __construct()
    {
        $this->types = new DeclaredTypeReader(fn (array $receivers, string $method) => null);
    }

    public function key(): string
    {
        return 'actor-reference-copies-1';
    }

    public function collect(ParsedFile $file): array
    {
        $found = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $isReferenceOf = $call->class instanceof Name
                && $call->class->toString() === ActorReference::class
                && $call->name instanceof Identifier
                && $call->name->toString() === 'of'
                && $call->getArgs() !== [];

            if ($isReferenceOf && in_array(ActorReference::class, $this->types->typesOf($call->getArgs()[0]->value), true)) {
                $found[] = ['line' => $call->getStartLine()];
            }
        }

        return $found;
    }

    // ----------[ Tests ]----------

    /**
     * ActorReference::of is given an actor, never a reference: a reference passed to it only comes back as a copy of
     * itself, so the reference is used as it is.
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
                return [new FixtureCase('a reference given to of is found whether a variable or a commands dispatcher and an actor passes', ['tests/Deprecated/Fixtures/ActorReferenceCopies/ActorReferenceCopy.php'], [['line' => 18], ['line' => 26]])];
            }

            public function test_a_reference_given_to_of_is_found_whether_a_variable_or_a_commands_dispatcher_and_an_actor_passes(): void
            {
                $found = ArchitectureTester::findings(ActorReferenceCopyScan::class,
                    [dirname(__DIR__, 2).'/Deprecated/Fixtures/ActorReferenceCopies/ActorReferenceCopy.php'],
                );

                $this->assertSame([18, 26], array_column($found, 'line'));
            }

            public function test_no_code_copies_a_reference(): void
            {
                $copies = [];

                foreach (ArchitectureTester::findingsInFolders(ActorReferenceCopyScan::class, [app_path(), ...DomainFileReader::domainCode()]) as $path => $findings) {
                    foreach ($findings as $finding) {
                        $copies[] = substr($path, strlen(base_path()) + 1).":{$finding['line']}";
                    }
                }

                $this->assertNoResults($copies, "ActorReference::of is given an ActorReference; use the reference as it is:\n"
                    .implode("\n", $copies));
            }
        };
    }
}
