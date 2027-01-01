<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Secrets\Console\CredentialServiceValidator;
use App\Engine\Secrets\Contracts\SecretStorage;
use App\Engine\Sharing\Commands\UpdateSharedLink\UpdateSharedLinkHandler;
use App\Http\Controllers\Records\ShowShareController;
use Domain\Artifacts\Http\Controllers\ShowLinkController;
use Domain\Integrations\Dto\KeyPermit;
use Domain\Integrations\Support\ChatAccess;
use Domain\Integrations\Support\IntegrationSecretReader;
use Domain\Integrations\Support\OwnerGithubKeyReader;
use Domain\Integrations\Support\SignInSeal;
use Domain\Integrations\Support\UserAccess;
use Domain\JournalLinks\Support\HostExchanger;
use Domain\JournalLinks\Support\JournalJoiner;
use Domain\JournalLinks\Tunnels\TunnelKeySafe;
use Domain\Machines\Support\OrderKey;
use Domain\Projects\Jobs\BackUpProjectStorage;
use Domain\Projects\Jobs\RestoreBackupIntoVolume;
use Domain\Projects\Support\BackupKeyReader;
use Domain\Secrets\Models\Secret;
use Override;
use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\ClassConstFetch;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Param;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a place that opens a sealed key and is not known for it, and one that permits itself to open the key of an
 * integration.
 *
 * @extends CodeValidator<string>
 */
final readonly class KeyPermitValidator extends CodeValidator
{
    /**
     * The only classes that give a permit for the key of an integration, each with what it asks first.
     */
    private const array GIVERS = [
        ChatAccess::class => 'What every chat allows that the turn of an agent counts for.',
        UserAccess::class => 'What the user who acts may use.',
        OwnerGithubKeyReader::class => 'The updater, which reads the private repository of the journal for its owners.',
    ];

    /**
     * The only classes that open a sealed key, each with why it may.
     */
    private const array OPENERS = [
        IntegrationSecretReader::class => 'Opens the token of an integration, with a permit alone.',
        SignInSeal::class => 'Opens the sign-in of an integration, with a permit alone.',
        CredentialServiceValidator::class => 'Opens the value it just made up, to see that the service works.',
        HostExchanger::class => 'The key two journals share for one chat, which no agent works with.',
        JournalJoiner::class => 'The key two journals share for one chat, which no agent works with.',
        TunnelKeySafe::class => 'The key of the tunnel, which belongs to the journal and not to a user.',
        BackUpProjectStorage::class => 'The key that locks the backups of one project.',
        RestoreBackupIntoVolume::class => 'The key that locks the backups of one project.',
        BackupKeyReader::class => 'The key that locks the backups of one project, for the user who asks for it.',
        OrderKey::class => 'The key the journal signs with for its machines, which no agent works with.',
        ShowLinkController::class => 'The secret of a public link, for a person who may share its artifact.',
        Secret::class => 'A secret a user keeps, whose own policy decides who opens it.',
        ShowShareController::class => 'The key of a public link, for a person who may share its record.',
        UpdateSharedLinkHandler::class => 'The key of a public link, sealed again for its next version by who shares it.',
    ];

    private const string OPENS = 'opens a sealed key';

    private const string PERMITS = 'gives a permit for a key';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'key-permit:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $class = $file->classNames()[0] ?? '';
        $faults = [];

        if ($class !== KeyPermit::class && ! array_key_exists($class, self::GIVERS)) {
            foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
                if ($call->class instanceof Name && $call->class->toString() === KeyPermit::class) {
                    $faults[] = "{$call->getStartLine()}\t".self::PERMITS;
                }
            }
        }

        if (! array_key_exists($class, self::OPENERS)) {
            $storages = self::storageNamesIn($file);

            foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
                if (self::isNamed($call, 'open') && self::isStorage($call->var, $storages)) {
                    $faults[] = "{$call->getStartLine()}\t".self::OPENS;
                }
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
        return 'The key of an integration opens with a KeyPermit alone, which ChatAccess gives for an agent and UserAccess '
            .'for a user: ask one of them, and open it with IntegrationSecretReader or SignInSeal. Does this place open '
            .'another kind of key? Put it in KeyPermitValidator::OPENERS, with why it may.';
    }

    // ----------[ Internals ]----------

    /**
     * The names of the parameters and properties of the file that hold the storage of sealed keys.
     *
     * @param  ParsedFile  $file
     * @return list<string>
     */
    private static function storageNamesIn(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Param::class) as $parameter) {
            $isStorage = $parameter->type instanceof Name && $parameter->type->toString() === SecretStorage::class;

            if ($isStorage && $parameter->var instanceof Variable && is_string($parameter->var->name)) {
                $names[] = $parameter->var->name;
            }
        }

        return $names;
    }

    /**
     * Whether the expression is one of the names, or the storage as the container makes it.
     *
     * @param  Expr  $expression
     * @param  list<string>  $storages
     * @return bool
     */
    private static function isStorage(Expr $expression, array $storages): bool
    {
        return match (true) {
            $expression instanceof Variable => in_array($expression->name, $storages, true),
            $expression instanceof PropertyFetch => $expression->name instanceof Identifier
                && in_array($expression->name->toString(), $storages, true),
            $expression instanceof MethodCall => self::isNamed($expression, 'make')
                && NodeIndex::findFirst($expression->args, self::namesStorage(...)) !== null,
            default => false,
        };
    }

    /**
     * Whether the node is the class name of the storage.
     */
    private static function namesStorage(Node $node): bool
    {
        return $node instanceof ClassConstFetch
            && $node->class instanceof Name
            && $node->class->toString() === SecretStorage::class;
    }

    private static function isNamed(MethodCall $call, string $name): bool
    {
        return $call->name instanceof Identifier && $call->name->toString() === $name;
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
            public function fixtures(): array
            {
                $opens = "\topens a sealed key";

                return [
                    new FixtureCase(
                        'a new place that opens a key or permits itself to is found, and a file that opens is not',
                        ['tests/Fixtures/KeyPermit'],
                        ["39\tgives a permit for a key", "24{$opens}", "29{$opens}", "34{$opens}"],
                    ),
                ];
            }
        };
    }
}
