<?php

declare(strict_types=1);

namespace App\Docker;

use App\Docker\Contracts\DockerApi;
use App\Docker\Dtos\ContainerInspection;
use App\Docker\Dtos\ContainerStart;
use App\Docker\Support\ContainerDescriptor;
use Illuminate\Container\Attributes\Config;
use Illuminate\Support\Str;

final readonly class ContainerOwnership
{
    public const string INSTALLATION = 'undo.installation';

    public const string DAEMON = 'undo.daemon';

    public const string OPERATION = 'undo.operation';

    public function __construct(
        private DockerApi $docker,
        #[Config('journal.docker.installation_id')]
        private string $installation,
        #[Config('journal.docker.daemon_id')]
        private string $daemon,
    ) {}

    public function mark(ContainerStart $start): ContainerStart
    {
        $operation = (string) Str::uuid();

        return $this->markForOperation($start, $operation);
    }

    public function markForOperation(ContainerStart $start, string $operation): ContainerStart
    {
        $labels = [self::OPERATION => $operation];

        if ($this->isVerified()) {
            $labels[self::INSTALLATION] = $this->installation;
            $labels[self::DAEMON] = $this->daemon;
        }

        return $start->withLabels($labels);
    }

    public function isVerified(): bool
    {
        return Str::isUuid($this->installation) && $this->daemon !== '' && $this->docker->daemonId() === $this->daemon;
    }

    /** @param array<string, string> $labels */
    public function hasScope(array $labels): bool
    {
        return $this->installation !== '' && $this->daemon !== ''
            && ($labels[self::INSTALLATION] ?? null) === $this->installation
            && ($labels[self::DAEMON] ?? null) === $this->daemon;
    }

    /** @param array<string, string> $labels */
    public function hasLocalInstallation(array $labels): bool
    {
        return $this->installation !== '' && ($labels[self::INSTALLATION] ?? null) === $this->installation;
    }

    public function wasCreatedBy(ContainerInspection $found, ContainerStart $start): bool
    {
        $operation = $start->labels[self::OPERATION];
        $digest = $start->digest();

        return $found->hasLabel(self::OPERATION, $operation) && $found->hasLabel(ContainerDescriptor::LABEL, $digest)
            && self::carriesEveryLabel($found, $start);
    }

    /**
     * Whether the container names the operation that created it, as every container made by a start of the journal does.
     */
    public function hasCreatorOperation(ContainerInspection $found): bool
    {
        $operation = $found->config->labels[self::OPERATION] ?? null;

        return is_string($operation) && Str::isUuid($operation);
    }

    private static function carriesEveryLabel(ContainerInspection $found, ContainerStart $start): bool
    {
        return array_all($start->labels, fn (string $value, string $key) => $found->hasLabel($key, $value));
    }
}
