<?php

declare(strict_types=1);

namespace Tests\Architecture\Validators;

use Tests\Architecture\Engine\ArchitectureValidator;
use Tests\Support\ScanCache\ParsedFile;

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
}
