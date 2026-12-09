<?php

declare(strict_types=1);

namespace App\Sessions\Data;

use App\Agents\Enums\ExecutionModeType;
use App\Bus\Support\Validation\ValidationOnRead;
use App\Processes\Data\ExecutionBudget;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\Validation\RequiredIf;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Where and with what one start runs: host or required container, the verified image a container uses, the workspace
 * it was frozen in, its budgets and the network capabilities it was admitted with. A profile's policy names no
 * workspace: each start's frozen policy carries its agent's. It holds no provider or journal secret.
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
        public readonly bool $isAttachable = false,
    ) {}

    /**
     * Where a profile base runs before its owner changes anything: its mode and contained budgets, no image of its
     * own and no network capability.
     */
    public static function defaultOf(ProfileBase $base): self
    {
        return new self($base->executionMode, null, $base->containedBudgets, [], $base->isAttachable());
    }

    /**
     * Whether the session runs in a container of its own: where its driver and the lines it runs are.
     */
    public function isSeparateContainer(): bool
    {
        return $this->mode === ExecutionModeType::RequiredContainer;
    }

    /**
     * The same policy for a start of a driver with or without a screen: a container is attachable only for a driver
     * that runs in a terminal of its own, whatever its profile allows; a driver without one runs a turn at a time.
     */
    public function forDriverScreen(bool $hasScreen): self
    {
        return clone ($this, ['isAttachable' => $this->isAttachable && $hasScreen]);
    }
}
