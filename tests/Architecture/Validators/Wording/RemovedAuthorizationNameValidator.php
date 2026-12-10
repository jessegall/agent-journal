<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators\Wording;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Architecture\Engine\ArchitectureValidatorTestCase;
use Tests\Architecture\Engine\FixtureCase;
use Tests\Deprecated\Support\ScanCache\ParsedFile;

/**
 * Nothing names a removed authorization excerpt: its classes, abilities and attribute. Each fault is
 * "path: name" with the name found.
 *
 * @extends ArchitectureValidator<string>
 */
final readonly class RemovedAuthorizationNameValidator extends ArchitectureValidator
{
    private const string REMOVED = '/\b(CommandAuthorization|ClassLevelAbilities|AuthorizedCommand'
        .'|ResourceAreaType|AbilityGrant|WithheldAbility|AbilityRequirement'
        .'|AbilityNotWithheld'
        .'|AbilityNotRegistered|ability_type|authorizationOf|operationNamed'
        .'|(?!ActorAbility\b)[A-Z][a-z]+Ability)\b|Attributes\\\\Operation\b/';

    // ----------[ Rule ]----------

    public function key(): string
    {
        return 'removed-authorization-names:1';
    }

    public function paths(): array
    {
        return [base_path('app'), base_path('domain')];
    }

    public function collect(ParsedFile $file): array
    {
        if (self::regexMatch(self::REMOVED, $file->code, $match) !== 1) {
            return [];
        }

        return [substr($file->path, strlen(base_path()) + 1).': '.$match[0]];
    }

    public function message(): string
    {
        return 'Remove each name of the removed authorization excerpt.';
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
                        'a removed class name is found',
                        ['tests/Deprecated/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedName.php'],
                        ['tests/Deprecated/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedName.php: AbilityGrant'],
                    ),
                    new FixtureCase(
                        'the removed Operation attribute is found',
                        ['tests/Deprecated/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedAttribute.php'],
                        ['tests/Deprecated/Fixtures/RemovedAuthorizationNameValidator/UsesRemovedAttribute.php: Attributes\\Operation'],
                    ),
                    new FixtureCase(
                        'the current ActorAbility name passes',
                        ['tests/Deprecated/Fixtures/RemovedAuthorizationNameValidator/KeepsCurrentName.php'],
                        [],
                    ),
                ];
            }
        };
    }
}
