<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Wording\WordLineValidator;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Only Inertia's live transport receives page changes: a frontend file that listens for page.changed itself would read
 * the page a second way beside the live props. Each fault is "line<TAB>text of the line"; the findings are `path:line`.
 *
 * @extends CodeValidator<string>
 */
final readonly class PageChangeListenerValidator extends CodeValidator
{
    /**
     * A listen call on page.changed, with or without the leading dot, on a channel or on the user's channel.
     */
    private const string LISTENER = '/(?:listen|listenOnUserChannel)\(\s*[\'"`]\.?page\.changed[\'"`]/';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'page-change-listener:1';
    }

    #[Override]
    public function fileNames(): array
    {
        return WordLineValidator::CODE_FILES;
    }

    #[Override]
    public function paths(): array
    {
        return [
            resource_path('js'),
            ...self::domainFolders('resources/js'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        $isGenerated = array_any(WordLineValidator::GENERATED, fn (string $piece) => str_contains($file->path, $piece));

        if ($isGenerated) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            if (self::regexMatch(self::LISTENER, $line) === 1) {
                $faults[] = ($index + 1)."\t".$line;
            }
        }

        return $faults;
    }

    #[Override]
    public function validate(array $facts): array
    {
        return WordLineValidator::locationsOf($facts);
    }

    #[Override]
    public function message(): string
    {
        return 'Mark the props live on the server; Inertia\'s Echo transport hears their events and reads them.';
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
                        'a page change listener is found by file and line with or without its dot',
                        [
                            'tests/Fixtures/PageChangeListeners',
                        ],
                        [
                            'tests/Fixtures/PageChangeListeners/declaredListener.ts:2',
                            'tests/Fixtures/PageChangeListeners/declaredListener.ts:3',
                            'tests/Fixtures/PageChangeListeners/declaredListener.ts:5',
                        ],
                    ),
                ];
            }
        };
    }
}
