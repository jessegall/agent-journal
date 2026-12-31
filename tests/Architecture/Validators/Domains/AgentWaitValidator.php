<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use Domain\Core\Agents\Data\AgentWaitData;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a wait of an agent that is not made from its reason: only then what happens next always belongs to it. Each fact
 * is "line<TAB>how it is made".
 *
 * @extends CodeValidator<string>
 */
final readonly class AgentWaitValidator extends CodeValidator
{
    /**
     * The one way to make a wait.
     */
    private const string ALLOWED = 'for';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'agent-waits:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('app'), base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_contains($file->path, '/tests/') && ! str_contains($file->path, '/Fixtures/')) {
            return [];
        }

        $facts = [];

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $made) {
            if ($made->class instanceof Name && $made->class->toString() === AgentWaitData::class) {
                $facts[] = "{$made->getStartLine()}\tnew";
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $isWait = $call->class instanceof Name && $call->class->toString() === AgentWaitData::class;

            if ($isWait && $call->name instanceof Identifier && $call->name->toString() !== self::ALLOWED) {
                $facts[] = "{$call->getStartLine()}\t{$call->name->toString()}";
            }
        }

        return $facts;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $waits) {
            $file = Str::after($path, base_path().'/');

            foreach ($waits as $wait) {
                [$line, $way] = explode("\t", $wait);

                $faults[] = "{$file}:{$line}\t{$way}";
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
        return 'An agent never waits without a reason and what happens next: make its wait with AgentWaitData::for. Is it '
            .'another reason? Add it to AgentWaitReason, which gives what happens next, with its words under agents.waits.';
    }

    // ----------[ Tests ]----------

    /**
     * {@inheritDoc}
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
                        'a wait is made from its reason alone',
                        ['tests/Fixtures/AgentWaits/src/WaitMaker.php'],
                        [
                            "tests/Fixtures/AgentWaits/src/WaitMaker.php:30\tnew",
                            "tests/Fixtures/AgentWaits/src/WaitMaker.php:38\tfrom",
                        ],
                    ),
                ];
            }
        };
    }
}
