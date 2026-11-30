<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Declarations;

use App\Connections\Exceptions\InstanceAddressRefused;
use App\Connections\Exceptions\IntegrationRefused;
use App\Connections\Integrations\ManifestFields;
use App\Connections\Integrations\Values\EndpointTemplate;
use App\Connections\Integrations\Values\InstanceAddresses;
use App\Connections\Integrations\Values\InstanceBase;

/**
 * Where a provider answers: its hosted base, and its named addresses (web, api) for the hosted service and, when it
 * offers one, for a self-hosted installation. Only the hosted addresses may be absolute; a self-hosted one is always
 * built from the installation's base. Every endpoint of the module starts at one of these addresses.
 */
final readonly class AddressDeclaration
{
    // An https origin with an optional port and plain path; never a user, a query or a fragment.
    private const string ORIGIN = '#^https://[a-z0-9.-]+(:[0-9]{1,5})?(/[A-Za-z0-9._~-]+)*$#';

    // A plain path after an address: segments of safe characters or {placeholders}, never .. or an empty segment,
    // with a closing slash kept where the provider's endpoint has one.
    private const string PATH = '#^(/(?!\.\.?(/|$))([A-Za-z0-9._~-]|\{[a-z_]+\})+)*/?$#';

    /**
     * @param  array<string, string>  $hosted
     * @param  array<string, string>  $selfHosted  empty when the provider has no self-hosted variant
     */
    private function __construct(public InstanceBase $defaultBase, public array $hosted, public array $selfHosted) {}

    public static function read(ManifestFields $fields): self
    {
        $fields->onlyMembers(['defaultBase', 'hosted', 'selfHosted']);
        $hosted = self::addressesOf($fields, 'hosted', isAbsoluteAllowed: true);

        $selfHosted = $fields->has('selfHosted')
            ? self::addressesOf($fields, 'selfHosted', isAbsoluteAllowed: false)
            : [];

        if ($selfHosted !== [] && array_keys($selfHosted) !== array_keys($hosted)) {
            throw $fields->refusal('selfHosted', 'it does not name the same addresses as hosted');
        }

        return new self(self::defaultBaseOf($fields), $hosted, $selfHosted);
    }

    /**
     * @return list<string>
     */
    public function names(): array
    {
        return array_keys($this->hosted);
    }

    public function defaultRoot(): string
    {
        return $this->defaultBase->root;
    }

    public function supportsSelfHosting(): bool
    {
        return $this->selfHosted !== [];
    }

    /**
     * The addresses of the installation at the given base: the hosted ones for exactly the default base, the
     * self-hosted ones for any other base the module allows.
     */
    public function resolve(InstanceBase $base, string $module): InstanceAddresses
    {
        $isHosted = $base->equals($this->defaultBase);

        if (! $isHosted && ! $this->supportsSelfHosting()) {
            throw InstanceAddressRefused::hostedOnly($module);
        }

        $roots = array_map(
            fn (string $address) => str_replace('{base}', $base->root, $address),
            $isHosted ? $this->hosted : $this->selfHosted,
        );

        return new InstanceAddresses($base, $isHosted, $roots);
    }

    /**
     * Reads an endpoint member: one of the module's addresses in braces followed by a plain path.
     */
    public function endpoint(ManifestFields $fields, string $name): EndpointTemplate
    {
        $endpoint = $fields->string($name);

        $startsAtAddress = preg_match('~^\{([a-z]+)\}(.*)$~', $endpoint, $parts) === 1
            && in_array($parts[1], $this->names(), true);

        if (! $startsAtAddress) {
            throw $fields->refusal($name, 'it does not start at one of the module\'s addresses');
        }

        if (preg_match(self::PATH, $parts[2]) !== 1) {
            throw $fields->refusal($name, 'its path is not a plain path');
        }

        return EndpointTemplate::parse($endpoint);
    }

    /**
     * Reads an endpoint given as an address member and a path member, such as an action's base and path.
     */
    public function endpointOf(ManifestFields $fields, string $addressName, string $pathName): EndpointTemplate
    {
        $address = $this->endpoint($fields, $addressName);
        $path = $fields->string($pathName);

        if ($address->path !== '' || ! str_starts_with($path, '/') || preg_match(self::PATH, $path) !== 1) {
            throw $fields->refusal($pathName, 'it is not a plain path after one of the module\'s addresses');
        }

        return new EndpointTemplate($address->address, $path);
    }

    private static function defaultBaseOf(ManifestFields $fields): InstanceBase
    {
        $defaultBase = $fields->matching('defaultBase', self::ORIGIN, 'an https address');

        try {
            return InstanceBase::fromHttps($defaultBase);
        } catch (InstanceAddressRefused $refused) {
            throw IntegrationRefused::field($fields->module, "{$fields->path}/defaultBase", $refused->getMessage(), $refused);
        }
    }

    /**
     * @return array<string, string>
     */
    private static function addressesOf(ManifestFields $fields, string $name, bool $isAbsoluteAllowed): array
    {
        $addresses = $fields->textsByName($name);

        if ($addresses === []) {
            throw $fields->refusal($name, 'it names no address');
        }

        foreach ($addresses as $address => $template) {
            $isValid = preg_match('~^\{base\}(.*)$~', $template, $parts) === 1
                ? preg_match(self::PATH, $parts[1]) === 1 && ! str_ends_with($parts[1], '/')
                : $isAbsoluteAllowed && preg_match(self::ORIGIN, $template) === 1;

            if (! $isValid) {
                throw $fields->object($name)->refusal($address, $isAbsoluteAllowed
                    ? 'it is neither the base with a plain path nor an https address'
                    : 'it is not the base with a plain path');
            }
        }

        return $addresses;
    }
}
