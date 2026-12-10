<?php

declare(strict_types=1);

namespace App\Deprecated\Console\Commands;

use App\Deprecated\Bus\ConsoleOwner;
use App\Deprecated\Bus\Contracts\CommandBus;
use App\Deprecated\Console\Concerns\ParsesOptionalOption;
use App\Deprecated\Sharing\Commands\ConfigureShareGateway\ConfigureShareGatewayCommand as ConfigureShareGateway;
use App\Deprecated\Sharing\Support\Gateways\GatewaySecretStore;
use Illuminate\Console\Command;

/**
 * The owner configures a gateway from the command line: each secret named with --secret is asked for at a hidden
 * prompt and kept in the credential store before the command runs, so its bytes never enter an argument, a command,
 * a receipt or a log.
 *
 * @deprecated
 */
final class ConfigureShareGatewayCommand extends Command
{
    use ParsesOptionalOption;

    protected $signature = 'share:gateway {gateway : The gateway key, such as tunler or ngrok} {--program-version= : The pinned program version} {--host= : The provider host} {--origin= : The fixed public origin, https://...} {--port=8100 : The listener port the gateway forwards to} {--secret=* : The name of a secret to enter} {--default : Make it the default once it is ready} {--request-key= : Send again under the key a failed attempt printed}';

    protected $description = 'Configure a share gateway; secrets are asked for at a hidden prompt';

    public function handle(ConsoleOwner $owner, GatewaySecretStore $secrets, CommandBus $commands): int
    {
        $requestKey = $this->optionalOption('request-key');

        return $owner->withinKeyed($requestKey, fn (string $key): int => $this->configureGateway($secrets, $commands, $key));
    }

    /**
     * Stores each named secret from a hidden prompt, then configures the gateway under the request key.
     */
    private function configureGateway(GatewaySecretStore $secrets, CommandBus $commands, string $key): int
    {
        $secretsOption = (array) $this->option('secret');
        $names = array_map(strval(...), $secretsOption);
        $references = array_values($names);

        foreach ($references as $reference) {
            $secrets->store($reference, (string) $this->secret("Enter the secret {$reference}"));
        }

        $configuration = $commands->run(new ConfigureShareGateway(
            (string) $this->argument('gateway'),
            (string) $this->option('program-version'),
            (string) $this->option('host'),
            (string) $this->option('origin'),
            (int) $this->option('port'),
            $references,
            (bool) $this->option('default'),
            $key,
        ))->get();

        $this->line(
            "The {$configuration->gatewayKey()} gateway is at version {$configuration->configurationVersion}.",
        );

        return self::SUCCESS;
    }
}
