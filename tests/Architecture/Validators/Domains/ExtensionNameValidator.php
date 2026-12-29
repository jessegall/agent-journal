<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Domains;

use App\Engine\Domains\Attributes\Registers;
use Illuminate\Support\Str;
use Override;
use PhpParser\Node\ArrayItem;
use PhpParser\Node\Attribute;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Expr\New_;
use PhpParser\Node\Expr\StaticCall;
use PhpParser\Node\Identifier;
use PhpParser\Node\Name;
use PhpParser\Node\Scalar\String_;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\ExtensionPlace;
use Tests\Support\ScanCache\NodeIndex;
use Tests\Support\ScanCache\ParsedFile;

/**
 * The names an extension of several domains shares with the whole journal: tables, indexes, record types, icons, routes
 * and tools begin with the name of the extension, and each text and config file is named after its domain.
 *
 * @extends CodeValidator<string>
 */
final readonly class ExtensionNameValidator extends CodeValidator
{
    /**
     * The attributes that name a route and a tool.
     */
    private const string ROUTE = 'App\\Http\\Screens\\Attributes\\Route';

    private const string TOOL = 'Laravel\\Mcp\\Server\\Attributes\\Name';

    private const string ICON = 'App\\Engine\\Data\\ExtensionIcon';

    private const string SCHEMA = 'Illuminate\\Support\\Facades\\Schema';

    /**
     * The calls of a migration that name a table, and those that name an index.
     */
    private const array TABLE_CALLS = ['create', 'table', 'rename'];

    private const array INDEX_CALLS = ['index', 'unique', 'fullText', 'spatialIndex'];

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            ...parent::paths(),
            ...self::domainFolders('database/migrations'),
            ...self::domainFolders('lang'),
            ...self::domainFolders('config'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $relative = substr($file->path, strlen(base_path()) + 1);
        $faults = [];

        foreach (ExtensionPlace::of($file->path) as $place) {
            $snake = Str::snake($place->name);
            $kebab = Str::kebab($place->name);

            foreach (self::namesIn($file, $place) as [$what, $written, $line]) {
                $isOwn = match ($what) {
                    'table', 'record type' => $written === $snake || str_starts_with($written, "{$snake}_"),
                    'index', 'tool' => str_starts_with($written, "{$snake}_"),
                    'icon' => str_starts_with($written, "{$kebab}:"),
                    'route' => $written === $kebab || str_starts_with($written, "{$kebab}."),
                    default => $written === $snake.'_'.Str::snake($place->domainFolder)
                        || $written === $kebab.'-'.Str::kebab($place->domainFolder),
                };

                if (! $isOwn) {
                    $faults[] = "{$relative}:{$line}\tThe {$what} {$written} is not named after the extension {$place->name}";
                }
            }
        }

        return $faults;
    }

    /**
     * Each shared name the file writes out: what it names, the name and its line.
     *
     * @return list<array{string, string, int}>
     */
    private static function namesIn(ParsedFile $file, ExtensionPlace $place): array
    {
        if (preg_match('~/(lang/[^/]+|config)/[^/]+\.php$~', $file->path) === 1) {
            return [['text or config file', basename($file->path, '.php'), 1]];
        }

        return [
            ...self::attributeNames($file),
            ...self::iconNames($file),
            ...self::databaseNames($file),
        ];
    }

    /**
     * The record types, routes and tools the attributes name.
     *
     * @return list<array{string, string, int}>
     */
    private static function attributeNames(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, Attribute::class) as $attribute) {
            $class = $attribute->name->toString();

            foreach ($attribute->args as $at => $argument) {
                $value = $argument->value;

                if ($class === self::TOOL && $value instanceof String_) {
                    $names[] = ['tool', $value->value, $value->getStartLine()];
                }

                if ($class === self::ROUTE && $at === 1 && $value instanceof String_) {
                    $names[] = ['route', $value->value, $value->getStartLine()];
                }

                if ($class === Registers::class && $argument->name?->toString() === 'models') {
                    foreach (NodeIndex::findInstanceOf($value, ArrayItem::class) as $item) {
                        if ($item->key instanceof String_) {
                            $names[] = ['record type', $item->key->value, $item->getStartLine()];
                        }
                    }
                }
            }
        }

        return $names;
    }

    /**
     * The icons the file names.
     *
     * @return list<array{string, string, int}>
     */
    private static function iconNames(ParsedFile $file): array
    {
        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, New_::class) as $creation) {
            $first = $creation->getArgs()[0]->value ?? null;

            if ($creation->class instanceof Name && $creation->class->toString() === self::ICON && $first instanceof String_) {
                $names[] = ['icon', $first->value, $first->getStartLine()];
            }
        }

        return $names;
    }

    /**
     * The tables and the indexes a migration names.
     *
     * @return list<array{string, string, int}>
     */
    private static function databaseNames(ParsedFile $file): array
    {
        if (! str_contains($file->path, '/database/migrations/')) {
            return [];
        }

        $names = [];

        foreach (NodeIndex::findInstanceOf($file->statements, StaticCall::class) as $call) {
            $first = $call->getArgs()[0]->value ?? null;
            $isSchema = $call->class instanceof Name && $call->class->toString() === self::SCHEMA
                && $call->name instanceof Identifier && in_array($call->name->toString(), self::TABLE_CALLS, true);

            if ($isSchema && $first instanceof String_) {
                $names[] = ['table', $first->value, $first->getStartLine()];
            }
        }

        foreach (NodeIndex::findInstanceOf($file->statements, MethodCall::class) as $call) {
            $second = $call->getArgs()[1]->value ?? null;
            $isIndex = $call->name instanceof Identifier && in_array($call->name->toString(), self::INDEX_CALLS, true);

            if ($isIndex && $second instanceof String_) {
                $names[] = ['index', $second->value, $second->getStartLine()];
            }
        }

        return $names;
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Tables, indexes, record types, icons, routes and tools of an extension of several domains begin with its name, and '
            .'a text or config file is named after its domain: rename it.';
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
                        'names that begin with the name of the extension are left alone',
                        ['tests/Fixtures/ExtensionNames/Good'],
                        [],
                    ),
                    new FixtureCase(
                        'the domains of the journal itself are left alone',
                        ['tests/Fixtures/ExtensionNames/Journal'],
                        [],
                    ),
                    new FixtureCase(
                        'a table, a route, a tool, a record type, an icon and a text file of another name are found',
                        ['tests/Fixtures/ExtensionNames/Bad'],
                        [
                            'tests/Fixtures/ExtensionNames/Bad/domain/Ports/database/migrations/2027_01_01_000000_create_ports_table.php:12	The table ports is not named after the extension Cargo',
                            'tests/Fixtures/ExtensionNames/Bad/domain/Ports/lang/en/ports.php:1	The text or config file ports is not named after the extension Cargo',
                            'tests/Fixtures/ExtensionNames/Bad/domain/Ports/src/PortsDomain.php:9	The record type port is not named after the extension Cargo',
                            'tests/Fixtures/ExtensionNames/Bad/domain/Ports/src/PortsNames.php:10	The tool ports_add is not named after the extension Cargo',
                            'tests/Fixtures/ExtensionNames/Bad/domain/Ports/src/PortsNames.php:15	The icon ports:anchor is not named after the extension Cargo',
                        ],
                    ),
                ];
            }
        };
    }
}
