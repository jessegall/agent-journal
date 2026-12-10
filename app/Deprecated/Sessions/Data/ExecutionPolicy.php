<?php

declare(strict_types=1);

namespace App\Deprecated\Sessions\Data;

use App\Agents\Enums\ExecutionModeType;
use App\Deprecated\Bus\Support\Validation\ValidationOnRead;
use App\Deprecated\Processes\Data\ExecutionBudget;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Where and with what one start runs: host or required container, the verified image a container uses, the workspace
 * it was frozen in, its budgets and the network capabilities it was admitted with. A profile's policy names no
 * workspace: each start's frozen policy carries its agent's. It holds no provider or journal secret.
 *
 * @deprecated
 */
#[ValidationOnRead]
#[MapName(SnakeCaseMapper::class)]
final class ExecutionPolicy extends Data
{
    /**
     * The folder a session works in when it has no project folder.
     */
    public const string SCRATCH_FOLDER = '/projects/scratch';

    /**
     * A container always names its verified image.
     *
     * @param  list<string>  $networkCapabilities
     */
    public function __construct(
        public readonly ExecutionModeType $mode,
        #[RequiredIf('mode', ExecutionModeType::RequiredContainer)]
        public readonly string|null $imageReference,
        public readonly ExecutionBudget $budgets,
        public readonly array $networkCapabilities,
    ) {}

    /**
     * Where an agent runs when no profile says otherwise: the protected host, with the agent's budgets, no image and no
     * network capability.
     */
    public static function defaults(): self
    {
        return new self(ExecutionModeType::ProtectedHost, null, ExecutionBudget::agent(), []);
    }

    /**
     * Whether the session runs in a container of its own: where its driver and the lines it runs are.
     */
    public function isSeparateContainer(): bool
    {
        return $this->mode === ExecutionModeType::RequiredContainer;
    }

}
