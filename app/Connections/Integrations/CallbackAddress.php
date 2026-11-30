<?php

declare(strict_types=1);

namespace App\Connections\Integrations;

use App\Connections\Exceptions\InstanceAddressRefused;
use App\Connections\Integrations\Values\InstanceBase;

/**
 * Where a provider sends the browser back to: the journal's fixed callback origin, as the deployment configures it
 * (a public address or the address of the gateway it opens), and a fixed path for the module and stage. It is never
 * read from a request's Host or forwarding headers.
 */
final readonly class CallbackAddress
{
    public const string PREFIX = '/integrations/callback';

    public const array STAGES = [
        'registration',
        'authorization',
    ];

    private function __construct(private InstanceBase $origin) {}

    public static function at(string $configuredOrigin): self
    {
        return new self(InstanceBase::fromHttps($configuredOrigin));
    }

    public function host(): string
    {
        return (string) parse_url($this->origin->root, PHP_URL_HOST);
    }

    /**
     * The address of one browser step on the callback origin, such as the handoff that sets an attempt's cookie.
     */
    public function stepUrl(string $step, string $code): string
    {
        return $this->origin->root.self::PREFIX."/{$step}/{$code}";
    }

    /**
     * The return address of one module's stage, such as /integrations/callback/gitlab/authorization.
     */
    public function returnFor(string $module, string $stage): string
    {
        if (! in_array($stage, self::STAGES, true)) {
            throw InstanceAddressRefused::malformed('a callback stage other than registration or authorization');
        }

        return $this->origin->root.self::PREFIX."/{$module}/{$stage}";
    }
}
