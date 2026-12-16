<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Finds a folder of the frontend whose name is not in kebab case.
 *
 * @extends CodeValidator<string>
 */
final readonly class FrontendFolderValidator extends CodeValidator
{
    /**
     * The name.
     */
    private const string NAME = '/^[a-z0-9]+(?:-[a-z0-9]+)*$/';

    /**
     * The script folder.
     */
    private const string SCRIPT_FOLDER = 'resources/js/';

    /**
     * The folders a generator writes, named after the PHP code.
     */
    private const string GENERATED = '~^(?:actions|routes|generated|wayfinder)/~';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'frontend-folders:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return [
            '*.vue',
            '*.ts',
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [
            base_path('resources/js'),
            base_path('domain'),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        $path = substr($file->path, strlen(base_path()) + 1);
        $inside = substr($path, (int) strpos($path, self::SCRIPT_FOLDER) + strlen(self::SCRIPT_FOLDER));
        $folder = dirname($inside);

        if ($folder === '.' || self::regexMatch(self::GENERATED, $inside) === 1) {
            return [];
        }

        $isNamed = static fn (string $name): bool => self::regexMatch(self::NAME, $name) === 1;

        if (array_all(explode('/', $folder), $isNamed)) {
            return [];
        }

        return [
            dirname($path),
        ];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function message(): string
    {
        return 'Name the folder in small letters with dashes, such as account or record-reader. Move it with php tools/refactor '
            .'move-frontend <folder>:<folder> --apply';
    }

    /**
     * Each folder once.
     *
     * @param  array<string, list<string>>  $facts
     * @return list<string>
     */
    #[Override]
    public function validate(array $facts): array
    {
        return array_values(array_unique(array_merge([], ...array_values($facts))));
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
                        'a folder with a capital is found, one in small letters is fine',
                        [
                            'tests/Fixtures/FrontendFolders',
                        ],
                        [
                            'tests/Fixtures/FrontendFolders/resources/js/components/noteList',
                        ],
                    ),
                ];
            }
        };
    }
}
