<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Infrastructure;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Support\DockerfileInstructions;
use Tests\Support\ScanCache\ParsedFile;

/**
 * An image the running journal builds itself goes through the Docker API, whose builder refuses what BuildKit allows.
 * Each fault is "line<TAB>fault".
 *
 * @extends CodeValidator<string>
 */
final readonly class ApiBuiltImageValidator extends CodeValidator
{
    private const string COPIED_TOGETHER = '~^(?:COPY|ADD)\s+(?:--\S+\s+)*+(?:\S+\s+\S.*|\S*\*\S*)\s+\S*[^/\s]$~';

    private const string BUILDKIT_OPTION = '~^(?:RUN\s+--\S+|(?:COPY|ADD)\s+(?:--\S+\s+)*--(?:chmod|link|parents|exclude))~';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'api-built-image:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['Dockerfile', '*.Dockerfile'];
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
        $faults = [];

        foreach (DockerfileInstructions::of($file->code) as $line => $instruction) {
            if (self::regexMatch(self::COPIED_TOGETHER, $instruction) === 1) {
                $faults[] = "{$line}\tseveral files go to a folder that does not end with a slash";
            }

            if (self::regexMatch(self::BUILDKIT_OPTION, $instruction) === 1) {
                $faults[] = "{$line}\tan option only BuildKit has";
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
        return 'The journal builds this image through the Docker API, without BuildKit: end the folder several files are '
            .'copied to with a slash, and use no option only BuildKit has.';
    }

    // ----------[ Tests ]----------

    /**
     * An image the journal builds itself builds with the builder of the Docker API.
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
                    new FixtureCase('what the builder of the Docker API refuses is found', [
                        'tests/Fixtures/Architecture/ApiBuiltImages',
                    ], [
                        "4\tseveral files go to a folder that does not end with a slash",
                        "7\tseveral files go to a folder that does not end with a slash",
                        "8\tan option only BuildKit has",
                        "9\tan option only BuildKit has",
                    ]),
                ];
            }
        };
    }
}
