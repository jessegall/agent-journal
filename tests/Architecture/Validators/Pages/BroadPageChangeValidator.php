<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Pages;

use Override;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Architecture\Validators\Wording\WordLineValidator;

/**
 * Pages refresh only on the events of exactly what changed: a page listener that ends a fact in one broad page change
 * would read every open page again. One scoped fact that refreshes several fields passes.
 */
final readonly class BroadPageChangeValidator extends WordLineValidator
{
    /**
     * A page listener that yields the broad page change.
     */
    private const string BROAD_YIELD = '/yield\s+new\s+PageChanged\(/';

    // ----------[ Rule ]----------

    public function __construct()
    {
        parent::__construct(self::BROAD_YIELD, ['*.php']);
    }

    #[Override]
    public function paths(): array
    {
        return [
            app_path(),
            ...self::domainFolders('src'),
        ];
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
        return 'Declare the lists the fact changes with ListSubjectFact, or its live value with LiveValueChanged.';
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
                        'a broad page change is found at its yield and a scoped fact passes',
                        [
                            'tests/Fixtures/NativeDelivery',
                        ],
                        [
                            'tests/Fixtures/NativeDelivery/BroadPage.php:17',
                        ],
                    ),
                ];
            }
        };
    }
}
