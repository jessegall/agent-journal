<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Bus\Routines\RoutineData;
use App\Docker\Dtos\ContainerStart;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Data;

final class StoredContainerStart extends Data implements RoutineData
{
    /**
     * @param  list<string>  $command
     * @param  array<string, string>  $hosts
     * @param  list<StoredMount>  $mounts
     * @param  array<string, string>  $labels
     */
    public function __construct(
        public readonly string $image,
        public readonly string $name,
        public readonly array $command,
        public readonly array $hosts,
        #[DataCollectionOf(StoredMount::class)]
        public readonly array $mounts,
        public readonly array $labels,
        public readonly string|null $workingFolder,
        public readonly ContainerCredential|null $credential,
    ) {}

    public static function fromTransport(ContainerStart $start, ContainerCredential|null $credential): self
    {
        return self::from([
            'image' => $start->image,
            'name' => $start->name,
            'command' => $start->command,
            'hosts' => $start->hosts,
            'mounts' => $start->mounts,
            'labels' => $start->labels,
            'workingFolder' => $start->workingFolder,
            'credential' => $credential,
        ]);
    }

    public function digest(): string
    {
        return $this->transport()->digest();
    }

    public function transport(): ContainerStart
    {
        $mounts = array_map(fn (StoredMount $mount) => $mount->transport(), $this->mounts);

        return new ContainerStart(
            image: $this->image,
            name: $this->name,
            command: $this->command,
            hosts: $this->hosts,
            mounts: $mounts,
            labels: $this->labels,
            workingFolder: $this->workingFolder,
        );
    }
}
