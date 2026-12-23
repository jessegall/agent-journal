<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Models\User;
use Override;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DomainDependencyReader;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A domain that names the model of the journal's users. A domain knows actors; who of them is a user, or owns the
 * journal, the engine says. Each fault is "line<TAB>names User".
 *
 * @extends CodeValidator<string>
 */
final readonly class UserTableValidator extends CodeValidator
{

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'user-table:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return self::domainCode();
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $faults = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Name::class) as $name) {
            if (DomainDependencyReader::fullNameOf($name) === User::class) {
                $faults["{$name->getStartLine()}\tnames User"] = true;
            }
        }

        return array_map(strval(...), array_keys($faults));
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Ask the engine who someone is: UserReader for the users, JournalOwners for the owners of the journal, '
            .'ActorNameReader for a name.';
    }

    // ----------[ Tests ]----------

    /**
     * Its fixtures.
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
                        'a class that reads the table of users is found where it names it; the engine\'s reader is not',
                        ['tests/Fixtures/UserTableReads'],
                        ["8\tnames User", "16\tnames User"],
                    ),
                ];
            }
        };
    }
}
