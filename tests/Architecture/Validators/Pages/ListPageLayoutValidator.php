<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A page drawn on the list page layout never supplies its own list or header: the layout draws them. Each fault is the
 * page's path from the project.
 *
 * @extends CodeValidator<string>
 */
final readonly class ListPageLayoutValidator extends CodeValidator
{
    private const string OVERRIDE = '~<(?:ListReaderLayout|PageHeader|HeaderActions)\b|\s#(?:top|list|empty)\b~';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'list-page-layout:1';
    }

    /**
     * @return non-empty-list<string>
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.vue'];
    }

    /**
     * @return list<string>
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('resources'), base_path('domain')];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $isPage = str_contains($file->path, '/pages/') && ! str_contains($file->path, '/partials/');

        if (! $isPage || ! str_contains($file->code, '<ListPageLayout')) {
            return [];
        }

        if (self::regexMatch(self::OVERRIDE, $file->code) !== 1) {
            return [];
        }

        return [substr($file->path, strlen(base_path()) + 1)];
    }

    #[Override]
    public function message(): string
    {
        return 'Let the list page layout draw the header and the list.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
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
                return [new FixtureCase('a list page cannot supply its list or header', ['tests/Fixtures/ListPageLayout'], ['tests/Fixtures/ListPageLayout'.'/domain/Notes/resources/js/pages/notes/Index.vue'])];
            }
        };
    }
}
