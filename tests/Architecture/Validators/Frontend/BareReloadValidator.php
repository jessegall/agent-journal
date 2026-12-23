<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A part of a page is read again without wiping the errors of a form on it. The fault is a call of router.reload, or of
 * router.get for named props, that does not say what becomes of the errors with preserveErrors. Each finding is
 * "<path>:<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class BareReloadValidator extends CodeValidator
{
    /**
     * A read through the router with all it is given.
     */
    private const string ROUTER_READ = '~\brouter\.(reload|get)\s*(\((?:[^()]++|(?2))*+\))~';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'bare-reloads:1';
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function fileNames(): array
    {
        return ['*.vue', '*.ts'];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function paths(): array
    {
        return [base_path('resources/js'), base_path('domain')];
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (str_ends_with($file->path, '.test.ts')) {
            return [];
        }

        $path = substr($file->path, strlen(base_path()) + 1);
        $faults = [];

        self::regexMatchAll(self::ROUTER_READ, $file->code, $reads, PREG_OFFSET_CAPTURE);

        foreach ($reads[0] as $index => [$read, $offset]) {
            $isPartial = $reads[1][$index][0] === 'reload' || str_contains($read, 'only:');

            if ($isPartial && ! str_contains($read, 'preserveErrors')) {
                $faults[] = "{$path}:".(substr_count(substr($file->code, 0, $offset), "\n") + 1);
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
        return 'Read a part of the page again with reloadProps() or readPropsAt() of @shared/partialReloads, so the error '
            .'of a form stays on the screen.';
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
                        'a part of a page read again without a word on the errors is found, one that keeps them is fine',
                        [
                            'tests/Fixtures/BareReloads/ReloadsBare.vue',
                            'tests/Fixtures/BareReloads/KeepsErrors.vue',
                        ],
                        [
                            'tests/Fixtures/BareReloads/ReloadsBare.vue:5',
                            'tests/Fixtures/BareReloads/ReloadsBare.vue:9',
                        ],
                    ),
                ];
            }
        };
    }
}
