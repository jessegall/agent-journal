<?php

declare(strict_types=1);

namespace App\Drivers\Routines\Data;

use App\Accounts\Routines\Data\SignInInput;
use App\Accounts\Routines\SignInContainerPreparation;
use App\Bus\Routines\Contracts\RoutineData;
use App\Bus\Routines\Exceptions\RoutineActionFailed;
use App\Data\Attributes\Rules\TextList;
use App\Docker\Data\ContainerLimit;
use App\Docker\Dtos\ContainerStart;
use App\Drivers\AgentContainerLabel;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\Validation\Present;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Optional;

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
        #[Present, TextList]
        public readonly array $command,
        #[Present]
        public readonly array $hosts,
        #[Present, DataCollectionOf(StoredMount::class)]
        public readonly array $mounts,
        #[Present]
        public readonly array $labels,
        public readonly string|null $workingFolder,
        public readonly ContainerCredential|null $credential,
        public readonly ContainerLimit|Optional $limit = new Optional(),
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
            'limit' => $start->limit ?? Optional::create(),
        ]);
    }

    public function signIn(): SignInInput|null
    {
        $attemptId = $this->labels[SignInContainerPreparation::ATTEMPT_LABEL] ?? null;

        if ($attemptId === null) {
            return null;
        }

        return SignInInput::from(['attemptId' => $attemptId]);
    }

    public function isBoundToSession(): bool
    {
        return isset($this->labels[AgentContainerLabel::SESSION_LABEL]);
    }

    public function session(): SessionInput
    {
        $id = $this->labels[AgentContainerLabel::SESSION_LABEL] ?? null;

        if ($id === null) {
            throw RoutineActionFailed::withCode('session_unavailable');
        }

        return SessionInput::from(['sessionId' => $id]);
    }

    public function digest(): string
    {
        return $this->transport()->digest();
    }

    public function transport(): ContainerStart
    {
        $mounts = array_map(fn (StoredMount $mount) => $mount->transport(), $this->mounts);
        $limit = $this->limit instanceof ContainerLimit ? $this->limit : null;

        return new ContainerStart(
            image: $this->image,
            name: $this->name,
            command: $this->command,
            hosts: $this->hosts,
            mounts: $mounts,
            labels: $this->labels,
            workingFolder: $this->workingFolder,
            limit: $limit,
        );
    }
}
