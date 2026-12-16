<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Override;
use Tests\Architecture\Engine\CodeValidator;
use Tests\Architecture\Engine\CodeValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Support\ScanCache\ParsedFile;

/**
 * Nothing names a removed authorization excerpt: its classes, abilities and attribute. Each fault is
 * "path: name" with the name found.
 *
 * @extends CodeValidator<string>
 */
final readonly class RemovedAuthorizationNameValidator extends CodeValidator
{
    /**
     * The removed.
     */
    private const string REMOVED = '/\b(CommandAuthorization|ClassLevelAbilities|AuthorizedCommand'
        .'|ResourceAreaType|AbilityGrant|WithheldAbility|AbilityRequirement'
        .'|AbilityNotWithheld'
        .'|AbilityNotRegistered|ability_type|authorizationOf|operationNamed'
        .'|(?!ActorAbility\b)[A-Z][a-z]+Ability)\b|Attributes\\\\Operation\b/';

    // ----------[ Rule ]----------

    #[Override]
    public function key(): string
    {
        return 'removed-authorization-names:1';
    }

    #[Override]
    public function paths(): array
    {
        return [
            base_path('app'),
            base_path('domain'),
        ];
    }

    #[Override]
    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::REMOVED, $file->code, $match) !== 1) {
            return [];
        }

        return [
            substr($file->path, strlen(base_path()) + 1).': '.$match[0],
        ];
    }

    #[Override]
    public function message(): string
    {
        return 'Remove each name of the removed authorization excerpt.';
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
                        'a removed class name is found',
                        [
                            'tests/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedName.php',
                        ],
                        [
                            'tests/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedName.php: AbilityGrant',
                        ],
                    ),
                    new FixtureCase(
                        'the removed Operation attribute is found',
                        [
                            'tests/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedAttribute.php',
                        ],
                        [
                            'tests/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedAttribute.php: Attributes\\Operation',
                        ],
                    ),
                    new FixtureCase(
                        'the current ActorAbility name passes',
                        [
                            'tests/Fixtures/RemovedAuthorizationNameValidator/KeepsCurrentName.php',
                        ],
                        [],
                    ),
                ];
            }
        };
    }
}
