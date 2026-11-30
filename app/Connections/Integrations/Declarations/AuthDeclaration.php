<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Integrations\Enums\PkceMethod;
use App\Connections\Integrations\Enums\RegistrationProfile;
use App\Connections\Integrations\ManifestFields;
use App\Connections\Integrations\Values\EndpointTemplate;

/**
 * How the journal registers its application with a provider and runs the OAuth authorization: the endpoints, the
 * scopes it asks for and, for GitHub, the repository permissions of its app.
 */
final readonly class AuthDeclaration
{
    private const array PERMISSION_LEVELS = [
        'read',
        'write',
    ];

    /**
     * @param  list<string>  $scopes
     * @param  array<string, string>  $permissions
     */
    private function __construct(
        public RegistrationProfile $registration,
        public EndpointTemplate $authorizeEndpoint,
        public EndpointTemplate $tokenEndpoint,
        public RevokeDeclaration $revoke,
        public array $scopes,
        public string $scopeSeparator,
        public PkceMethod $pkce,
        public array $permissions,
    ) {}

    public static function read(ManifestFields $fields, AddressDeclaration $addresses): self
    {
        $fields->onlyMembers(
            ['registration', 'authorize', 'token', 'revoke', 'scopes', 'scopeSeparator', 'pkce', 'permissions'],
        );

        $permissions = $fields->has('permissions') ? $fields->textsByName('permissions') : [];

        foreach ($permissions as $permission => $level) {
            if (! in_array($level, self::PERMISSION_LEVELS, true)) {
                throw $fields->object('permissions')->refusal($permission, 'it is neither read nor write');
            }
        }

        return new self(
            $fields->oneOf('registration', RegistrationProfile::class),
            $addresses->endpoint($fields, 'authorize'),
            $addresses->endpoint($fields, 'token'),
            RevokeDeclaration::read($fields->object('revoke'), $addresses),
            self::scopesOf($fields),
            $fields->matching('scopeSeparator', '~^[ ,]$~', 'a space or a comma'),
            $fields->oneOf('pkce', PkceMethod::class),
            $permissions,
        );
    }

    /**
     * @return list<string>
     */
    private static function scopesOf(ManifestFields $fields): array
    {
        $scopes = $fields->texts('scopes');

        foreach ($scopes as $index => $scope) {
            if (preg_match('~^[A-Za-z0-9_:.-]+$~', $scope) !== 1) {
                throw $fields->refusal("scopes/{$index}", 'it is not a plain scope name');
            }
        }

        return $scopes;
    }
}
