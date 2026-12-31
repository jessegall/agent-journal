<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;

/**
 * The journal holds nothing of a plugin that others make: no code, text or file of it names its key, name or program.
 */
final readonly class PluginNameValidator extends WordLineValidator
{
    /**
     * The key, name and program of each known plugin, whatever the case of their letters.
     */
    private const array KNOWN_PLUGINS = ['code-commandments', 'code commandments', 'codecommandments', 'commandments'];

    /**
     * Where the journal's own code, texts and programs stand.
     */
    private const array JOURNAL_FOLDERS = ['app', 'domain', 'resources', 'rust'];

    /**
     * The names of the files read, those of Rust among them.
     */
    private const array FILE_NAMES = [...self::PROJECT_FILES, '*.rs'];

    /**
     * What is built or installed.
     */
    private const array BUILT = [...self::GENERATED, '/target/', '/vendor/', '/node_modules/'];

    /**
     * A migration that was shipped is never changed, and this one was written while a plugin was built in.
     */
    private const array SHIPPED = [
        'domain/Plugins/database/migrations/2027_01_11_150000_name_the_checker_of_code_commandments.php',
    ];

    // ----------[ Rule ]----------

    public function __construct()
    {
        $names = implode('|', array_map(preg_quote(...), self::KNOWN_PLUGINS));

        parent::__construct("/{$names}/i", self::FILE_NAMES, self::BUILT, self::SHIPPED);
    }

    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), self::JOURNAL_FOLDERS);
    }

    #[Override]
    public function codeFiles(): array
    {
        return [base_path('tests/Architecture/Validators/Wording/WordLineValidator.php')];
    }

    #[Override]
    public function message(): string
    {
        return 'Take the name of the plugin off each line named: what is its own comes from its release.';
    }

    // ----------[ Tests ]----------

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
                        'the key, name and program of a known plugin are found and a made-up one passes',
                        [
                            'tests/Fixtures/PluginNameValidator/Naming.php',
                            'tests/Fixtures/PluginNameValidator/MadeUp.php',
                        ],
                        [
                            'tests/Fixtures/PluginNameValidator/Naming.php:12',
                            'tests/Fixtures/PluginNameValidator/Naming.php:14',
                            'tests/Fixtures/PluginNameValidator/Naming.php:16',
                        ],
                    ),
                ];
            }
        };
    }
}
