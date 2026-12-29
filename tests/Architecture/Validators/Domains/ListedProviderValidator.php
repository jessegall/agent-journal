<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Drivers\Accounts\Contracts\AccountProviderRegistry;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a page, tool or menu that lists every driver, also those nobody signed in to. Each fact is a line number.
 *
 * @extends CodeValidator<int>
 */
final readonly class ListedProviderValidator extends CodeValidator
{
    /**
     * The folders whose classes draw what a user or an agent chooses from.
     */
    private const array FOLDERS = ['/Data/', '/Http/', '/Mcp/', '/Menus/'];

    /**
     * The names the registry of drivers is held by.
     */
    private const array HOLDERS = ['providers', 'registry'];

    /**
     * The places that list every driver, as a user signs in there.
     */
    private const array SIGN_IN = [
        'AddAccountDialogData',
        'ConnectionMenuReader',
        'StartMenuReader',
    ];

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'listed-providers:1';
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
        if (! Str::contains($file->path, self::FOLDERS) || ! self::usesRegistry($file)) {
            return [];
        }

        $lines = [];

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            if (self::listsEveryProvider($call)) {
                $lines[] = $call->getStartLine();
            }
        }

        return $lines;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function validate(array $facts): array
    {
        $faults = [];

        foreach ($facts as $path => $lines) {
            if (in_array(basename($path, '.php'), self::SIGN_IN, true)) {
                continue;
            }

            $file = Str::after($path, base_path().'/');

            foreach ($lines as $line) {
                $faults[] = "{$file}:{$line}";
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
        return 'A driver nobody signed in to is shown only where a user signs in: list drivers with PresentProviders.';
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
                        'a page lists the drivers its actor has, never every driver',
                        ['tests/Fixtures/ListedProviders/Http/ProviderPicker.php'],
                        ['tests/Fixtures/ListedProviders/Http/ProviderPicker.php:25'],
                    ),
                ];
            }
        };
    }

    /**
     * Whether the file names the registry of drivers.
     */
    private static function usesRegistry(ParsedFile $file): bool
    {
        foreach (NodeIndex::findInstanceOf($file->statements, Name::class) as $name) {
            if ($name->toString() === AccountProviderRegistry::class) {
                return true;
            }
        }

        return false;
    }

    /**
     * Whether the call asks the registry for all it has.
     */
    private static function listsEveryProvider(MethodCall $call): bool
    {
        if (! $call->name instanceof Identifier || $call->name->toString() !== 'all') {
            return false;
        }

        $holder = $call->var;

        if ($holder instanceof PropertyFetch && $holder->name instanceof Identifier) {
            return in_array($holder->name->toString(), self::HOLDERS, true);
        }

        return $holder instanceof Variable && in_array($holder->name, self::HOLDERS, true);
    }
}
