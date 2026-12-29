<?php

declare(strict_types=1);

namespace Domain\Tasks\Data;

use App\Engine\Data\Attributes\Trimmed;
use App\Engine\Data\CommandData;
use Domain\Tasks\Enums\OpensWhen;
use Spatie\LaravelData\Attributes\Validation\Date;
use Spatie\LaravelData\Attributes\Validation\Filled;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Optional;

/**
 * Why a task is blocked and what opens it again.
 */
final class BlockTaskData extends CommandData
{
    /**
     * The most waits one task has.
     */
    public const int WAITS_LIMIT = 10;

    /**
     * @param  string  $reason
     * @param  list<string>  $waitsFor  records written as type:id
     * @param  string|Optional  $until  the time it opens at
     * @param  string|Optional  $check  the command that opens it once it passes
     * @param  OpensWhen  $opensWhen
     */
    public function __construct(
        #[Trimmed]
        #[Filled, Max(2000)]
        public readonly string $reason,
        #[Max(self::WAITS_LIMIT)]
        public readonly array $waitsFor = [],
        #[Date]
        public readonly string|Optional $until = new Optional(),
        #[Filled, Max(2000)]
        public readonly string|Optional $check = new Optional(),
        public readonly OpensWhen $opensWhen = OpensWhen::All,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $reason
     * @param  list<string>  $waitsFor
     * @param  string|Optional  $until
     * @param  string|Optional  $check
     * @param  OpensWhen  $opensWhen
     * @return static
     */
    public static function new(
        string $reason,
        array $waitsFor = [],
        string|Optional $until = new Optional(),
        string|Optional $check = new Optional(),
        OpensWhen $opensWhen = OpensWhen::All,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * Leaves out the fields a form sends empty.
     *
     * @param  array<string, mixed>  $properties
     * @return array<string, mixed>
     */
    public static function prepareForPipeline(array $properties): array
    {
        return array_filter($properties, filled(...));
    }

    /**
     * Whether something opens the task by itself.
     */
    public function hasOpener(): bool
    {
        return $this->waitsFor !== [] || ! $this->until instanceof Optional || ! $this->check instanceof Optional;
    }
}
