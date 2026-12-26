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
    /**
     * The shipped migration keeps its original source so existing journals can upgrade.
     */
    private const string SHIPPED_ROOTS = 'domain/Scripts/database/migrations/'
        .'2026_12_14_130000_push_root_states_of_users.php';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'user-table:2';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [...self::domainCode(), ...self::domainFolders('database/migrations')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if ($file->path === base_path(self::SHIPPED_ROOTS)) {
            return [];
        }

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
                        ['tests/Fixtures/UserTableReads/ShelfReaders.php'],
                        ["8\tnames User", "16\tnames User"],
                    ),
                    new FixtureCase(
                        'a new domain migration is found where it imports and uses User',
                        ['tests/Fixtures/UserTableReads/database/migrations/2027_01_01_000000_read_users.php'],
                        ["5\tnames User", "12\tnames User"],
                    ),
                ];
            }
        };
    }
}
