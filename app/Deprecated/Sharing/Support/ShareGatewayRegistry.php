<?php

declare(strict_types=1);

namespace App\Deprecated\Sharing\Support;

use App\Deprecated\Resolvers\Sharing\ShareGatewayConfigurationResolver;
use App\Deprecated\Sharing\Contracts\ShareGateway;
use App\Deprecated\Sharing\Exceptions\ShareGatewayInvalid;
use App\Deprecated\Sharing\Exceptions\UnknownShareGateway;
use App\Deprecated\Sharing\Models\ShareGatewayConfiguration;
use App\Deprecated\Sharing\Models\ShareGatewayEndpoint;
use App\Deprecated\Sharing\Support\Gateways\GatewayConfiguration;
use App\Deprecated\Sharing\Support\Gateways\GatewayHealth;
use App\Deprecated\Sharing\Support\Gateways\GatewayOperation;
use App\Deprecated\Sharing\Support\Gateways\GatewaySetupValidator;
use App\Engine\Reflection\Contracts\ReflectorFactory;
use Illuminate\Contracts\Container\Container;

/**
 * Every share gateway by its key, such as tunler, from Core and the domains. It keeps class names only and builds a
 * gateway when one is asked for.
 *
 * @deprecated
 */
final class ShareGatewayRegistry
{
    /**
     * @var array<string, class-string<ShareGateway>>
     */
    private array $gatewayClasses = [];

    public function __construct(private readonly Container $container, private readonly ReflectorFactory $reflectors) {}

    /**
     * @param  string  $class  a class name, refused unless it is a ShareGateway
     *
     * @throws ShareGatewayInvalid
     */
    public function register(string $key, string $class): void
    {
        if ($this->isRegisteredGateway($key)) {
            throw ShareGatewayInvalid::repeated($key);
        }

        if (! $this->reflectors->isSubclassOf($class, ShareGateway::class)) {
            throw ShareGatewayInvalid::notAGateway($key, $class);
        }

        $this->gatewayClasses[$key] = $class;
    }

    public function has(string $key): bool
    {
        return array_key_exists($key, $this->gatewayClasses);
    }

    /**
     * @throws UnknownShareGateway
     */
    public function get(string $key): ShareGateway
    {
        if (! $this->has($key)) {
            throw UnknownShareGateway::forKey($key);
        }

        return $this->container->make($this->gatewayClasses[$key]);
    }

    /**
     * What the configuration's gateway says is missing before it can open; a read only.
     *
     * @throws UnknownShareGateway
     */
    public function setupValidationOf(string $gatewayKey, GatewayConfiguration $configuration): GatewaySetupValidator
    {
        return $this->get($gatewayKey)->setupValidation($configuration);
    }

    /**
     * Why the revision's gateway is not ready; none for a disabled revision or one whose gateway is not registered,
     * since neither is asked.
     *
     * @return list<string>
     */
    public function setupProblemsOf(ShareGatewayConfiguration $configuration): array
    {
        if ($this->hasUnavailableGateway($configuration)) {
            return [];
        }

        $validation = $this->setupValidationOf($configuration->gateway_key, $configuration->to_configuration);

        return $validation->problems;
    }

    /**
     * The gateway that carries out the claimed operation.
     *
     * @throws UnknownShareGateway
     */
    public function forOperation(GatewayOperation $operation): ShareGateway
    {
        return $this->get($operation->settings()->gatewayKey);
    }

    /**
     * Whether the open endpoint still answers, asked of the gateway that opened it.
     *
     * @throws UnknownShareGateway
     */
    public function healthOf(ShareGatewayEndpoint $endpoint): GatewayHealth
    {
        $gatewayKey = ShareGatewayConfigurationResolver::one($endpoint->share_gateway_configuration_id)->resolve()->gateway_key;

        return $this->get($gatewayKey)->health($endpoint->to_gateway_endpoint);
    }

    /**
     * @return list<string>
     */
    public function keys(): array
    {
        return array_keys($this->gatewayClasses);
    }

    private function isRegisteredGateway(string $key): bool
    {
        return array_key_exists($key, $this->gatewayClasses);
    }

    private function hasUnavailableGateway(ShareGatewayConfiguration $configuration): bool
    {
        return $configuration->isDisabled() || ! $this->has($configuration->gateway_key);
    }
}
