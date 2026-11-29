<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Integrations\Declarations\RevokeDeclaration;
use App\Connections\Integrations\Enums\AuthMechanism;
use App\Connections\Integrations\Enums\IdentityProfile;
use App\Connections\Integrations\Enums\RecipientPurpose;
use App\Connections\Integrations\Enums\RevokeProfile;
use App\Connections\Integrations\Values\InstanceAddresses;
use App\Connections\Integrations\Values\ModuleDigests;
use App\Connections\Integrations\Values\Recipient;
use App\Settings\Enums\ActionMethod;

/**
 * Everything one connection may send its credentials to, for one module at one instance with one OAuth client: each
 * recipient by purpose, the issuer, the callback, the capabilities and the module's two digests. Its digest is what an
 * approval names; any change to any of these is a different policy.
 */
final readonly class IntegrationPolicy
{
    /**
     * @param  array<string, Recipient>  $recipients  by their key, such as token:token or action:issue.lookup
     * @param  list<string>  $capabilities
     */
    private function __construct(
        public string $module,
        public string $base,
        public string $issuer,
        public string $clientId,
        public string $callback,
        public array $capabilities,
        public ModuleDigests $digests,
        public array $recipients,
    ) {}

    public static function of(
        IntegrationDefinition $definition,
        InstanceAddresses $addresses,
        string $clientId,
        string $callback,
        ModuleDigests $digests,
    ): self {
        $auth = $definition->auth;
        $recipients = [
            Recipient::at(
                RecipientPurpose::Authorize,
                'authorize',
                ActionMethod::Get,
                $addresses,
                $auth->authorizeEndpoint,
                AuthMechanism::BrowserRedirect,
            ),
            Recipient::at(
                RecipientPurpose::Token,
                'token',
                ActionMethod::Post,
                $addresses,
                $auth->tokenEndpoint,
                AuthMechanism::ClientSecretForm,
            ),
            self::revokeRecipient($auth->revoke, $addresses),
            Recipient::at(
                RecipientPurpose::Identity,
                'identity',
                $definition->identity->profile === IdentityProfile::Graphql ? ActionMethod::Post : ActionMethod::Get,
                $addresses,
                $definition->identity->endpoint,
                AuthMechanism::BearerToken,
            ),
        ];

        foreach ($definition->actions as $action) {
            $recipients[] = Recipient::at(
                RecipientPurpose::Action,
                $action->key,
                $action->method,
                $addresses,
                $action->endpoint,
                AuthMechanism::BearerToken,
            );
        }

        if ($definition->git !== null) {
            $recipients[] = Recipient::at(
                RecipientPurpose::Git,
                'git',
                ActionMethod::Post,
                $addresses,
                $definition->git->base,
                AuthMechanism::GitPassword,
            );
        }

        $byKey = [];

        foreach ($recipients as $recipient) {
            $byKey[$recipient->key()] = $recipient;
        }

        ksort($byKey);

        return new self(
            $definition->key,
            $addresses->base->root,
            $addresses->url($definition->issuer),
            $clientId,
            $callback,
            $definition->capabilities,
            $digests,
            $byKey,
        );
    }

    /**
     * The policy as an approval keeps it, restored to read a recipient it approved, such as an original revoke address.
     *
     * @param  array<string, mixed>  $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        return new self(
            $snapshot['module'],
            $snapshot['base'],
            $snapshot['issuer'],
            $snapshot['clientId'],
            $snapshot['callback'],
            $snapshot['capabilities'],
            ModuleDigests::fromSnapshot($snapshot['digests']),
            array_map(Recipient::fromSnapshot(...), $snapshot['recipients']),
        );
    }

    public function recipient(RecipientPurpose $purpose, string $name): Recipient
    {
        return $this->recipients["{$purpose->value}:{$name}"];
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshot(): array
    {
        return [
            'module' => $this->module,
            'base' => $this->base,
            'issuer' => $this->issuer,
            'clientId' => $this->clientId,
            'callback' => $this->callback,
            'capabilities' => $this->capabilities,
            'digests' => $this->digests->snapshot(),
            'recipients' => array_map(fn (Recipient $recipient) => $recipient->snapshot(), $this->recipients),
        ];
    }

    public function digest(): string
    {
        return hash('sha256', json_encode($this->snapshot(), JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES));
    }

    private static function revokeRecipient(RevokeDeclaration $revoke, InstanceAddresses $addresses): Recipient
    {
        [$method, $mechanism] = match ($revoke->profile) {
            RevokeProfile::GithubGrant => [ActionMethod::Delete, AuthMechanism::ClientBasic],
            RevokeProfile::FormToken => [ActionMethod::Post, AuthMechanism::BearerToken],
            RevokeProfile::FormClientToken => [ActionMethod::Post, AuthMechanism::ClientSecretForm],
        };

        return Recipient::at(RecipientPurpose::Revoke, 'revoke', $method, $addresses, $revoke->endpoint, $mechanism);
    }
}
