<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Frontend;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * A component or script never writes through the router by itself: every change of a page runs through its one
 * PageActionHost, and what a person types is a form of its own. The fault is a call of router.post, put, patch or
 * delete anywhere but a test. Each finding is "<path>:<line>".
 *
 * @extends CodeValidator<string>
 */
final readonly class RouterWriteValidator extends CodeValidator
{
    /**
     * A write through the router.
     */
    private const string ROUTER_WRITE = '~\brouter\.(?:post|put|patch|delete)\s*\(~';

    // ----------[ Rule ]----------

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function key(): string
    {
        return 'router-writes:2';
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

        if (str_ends_with($path, '.test.ts')) {
            return [];
        }

        $faults = [];

        foreach (explode("\n", $file->code) as $index => $line) {
            $isChain = trim($line) === 'router';

            if ($isChain || self::regexMatch(self::ROUTER_WRITE, $line) === 1) {
                $faults[] = "{$path}:".($index + 1);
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
        return 'Let the page send the change as an action and hand it to its PageActionHost with usePageActions(); '
            .'what a person types is a form that posts with useForm or <Form>.';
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
                        'a component that posts through the router is found, one that runs an action is fine',
                        [
                            'tests/Fixtures/RouterWrites/PostsItself.vue',
                            'tests/Fixtures/RouterWrites/ChainsItself.vue',
                            'tests/Fixtures/RouterWrites/RunsAnAction.vue',
                        ],
                        [
                            'tests/Fixtures/RouterWrites/ChainsItself.vue:5',
                            'tests/Fixtures/RouterWrites/PostsItself.vue:7',
                        ],
                    ),
                ];
            }
        };
    }
}
