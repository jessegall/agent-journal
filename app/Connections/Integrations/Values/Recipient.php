<?php

declare(strict_types=1);

namespace App\Connections\Integrations\Values;

use App\Connections\Integrations\Enums\AuthMechanism;
use App\Connections\Integrations\Enums\RecipientPurpose;
use App\Settings\Enums\ActionMethod;

/**
 * One destination the journal may send an integration's credentials to: what for, the exact method, host, port and
 * https address template, and how the credentials travel. Typed path values are filled in only at the template's
 * placeholders, each encoded on its own, so a request never reaches a path the approval did not name.
 */
final readonly class Recipient
{
    private function __construct(
        public RecipientPurpose $purpose,
        public string $name,
        public ActionMethod $method,
        public string $host,
        public int $port,
        public string $urlTemplate,
        public AuthMechanism $mechanism,
    ) {}

    public static function at(
        RecipientPurpose $purpose,
        string $name,
        ActionMethod $method,
        InstanceAddresses $addresses,
        EndpointTemplate $endpoint,
        AuthMechanism $mechanism,
    ): self {
        $urlTemplate = $addresses->root($endpoint->address).$endpoint->path;
        $origin = parse_url($addresses->root($endpoint->address));

        return new self($purpose, $name, $method, $origin['host'] ?? '', $origin['port'] ?? 443, $urlTemplate, $mechanism);
    }

    /**
     * The recipient as an approval kept it, such as the original revoke address a cleanup must still use.
     *
     * @param  array{purpose: string, name: string, method: string, host: string, port: int, url: string, mechanism: string}  $snapshot
     */
    public static function fromSnapshot(array $snapshot): self
    {
        return new self(
            RecipientPurpose::from($snapshot['purpose']),
            $snapshot['name'],
            ActionMethod::from($snapshot['method']),
            $snapshot['host'],
            $snapshot['port'],
            $snapshot['url'],
            AuthMechanism::from($snapshot['mechanism']),
        );
    }

    public function key(): string
    {
        return "{$this->purpose->value}:{$this->name}";
    }

    /**
     * @param  array<string, string|int>  $values  the placeholders' values, such as the client id of a revoke path
     */
    public function url(array $values = []): string
    {
        return EndpointTemplate::filled($this->urlTemplate, $values);
    }

    /**
     * @return array{purpose: string, name: string, method: string, host: string, port: int, url: string, mechanism: string}
     */
    public function snapshot(): array
    {
        return [
            'purpose' => $this->purpose->value,
            'name' => $this->name,
            'method' => $this->method->value,
            'host' => $this->host,
            'port' => $this->port,
            'url' => $this->urlTemplate,
            'mechanism' => $this->mechanism->value,
        ];
    }
}
