<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;

/**
 * Code and its texts call the person using the journal the user, never a human or a person, in every file the
 * project writes: its code, tests, tools, documents, designs, scripts and Docker files.
 */
final readonly class UserWordValidator extends WordLineValidator
{
    /**
     * Where the project writes its own files.
     */
    private const array PROJECT_FOLDERS = [
        'app',
        'domain',
        'tests',
        'resources',
        'tools',
        'database',
        'config',
        'routes',
        'scripts',
        'bootstrap',
        '.docker',
        '.commandments/custom',
    ];

    /**
     * The root files.
     */
    private const array ROOT_FILES = [
        'CLAUDE.md',
        'README.md',
        'compose.yaml',
        '.env.example',
    ];

    // ----------[ Rule ]----------

    public function __construct()
    {
        parent::__construct(self::USER_WORDS, self::PROJECT_FILES, self::NOT_PROJECT);
    }

    #[Override]
    public function paths(): array
    {
        return array_map(base_path(...), [...self::PROJECT_FOLDERS, ...self::ROOT_FILES]);
    }

    #[Override]
    public function codeFiles(): array
    {
        return [
            base_path('tests/Architecture/Validators/Wording/WordLineValidator.php'),
        ];
    }

    #[Override]
    public function message(): string
    {
        return 'Say user, not human or person, on each line named.';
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
                        'a line saying person is found and one saying user and personal passes',
                        [
                            'tests/Fixtures/UserWordValidator/Waiting.php',
                            'tests/Fixtures/UserWordValidator/Calling.php',
                        ],
                        [
                            'tests/Fixtures/UserWordValidator/Waiting.php:8',
                        ],
                    ),
                ];
            }
        };
    }
}
