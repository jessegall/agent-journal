<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Wording\WordLineValidator;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Only Inertia's live transport receives page changes: a frontend file that listens for page.changed itself would read
 * the page a second way beside the live props. Each fault is "line<TAB>text of the line"; the findings are `path:line`.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class PageChangeListenerValidator extends ArchitectureValidator
{
    /**
     * A listen call on page.changed, with or without the leading dot, on a channel or on the user's channel.
     */
    private const string LISTENER = '/(?:listen|listenOnUserChannel)\(\s*[\'"`]\.?page\.changed[\'"`]/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'page-change-listener:1';
    }

    public function fileNames(): array
    {
        return WordLineValidator::CODE_FILES;
    }

    public function paths(): array
    {
        return [resource_path('js'), ...self::domainFolders('resources/js')];
    }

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

    public function validate(array $facts): array
    {
        return WordLineValidator::locationsOf($facts);
    }

    public function message(): string
    {
        return 'Mark the props live on the server; Inertia\'s Echo transport hears their events and reads them.';
    }

    // ----------[ Tests ]----------

    /**
     * Its own tests, for what its fixtures cannot say: none written yet.
     */
    public function tests(): ArchitectureValidatorTestCase
    {
        return new class($this) extends ArchitectureValidatorTestCase
        {
            /**
             * @return list<FixtureCase>
             */
            public function fixtures(): array
            {
                return [
                    new FixtureCase(
                        'a page change listener is found by file and line with or without its dot',
                        ['tests/Deprecated/Fixtures/PageChangeListeners'],
                        [
                            'tests/Deprecated/Fixtures/PageChangeListeners/declaredListener.ts:2',
                            'tests/Deprecated/Fixtures/PageChangeListeners/declaredListener.ts:3',
                            'tests/Deprecated/Fixtures/PageChangeListeners/declaredListener.ts:5',
                        ],
                    ),
                ];
            }
        };
    }
}
