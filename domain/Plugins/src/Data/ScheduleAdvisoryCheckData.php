<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\CommandData;
use App\Engine\Options\Option;
use Domain\Plugins\Dto\WorkingFolder;
use Domain\Plugins\Enums\CheckoutScope;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Ulid;

/**
 * What an agent's edits schedule a check with: the id the run gets, chosen by the state that waits for it, the project
 * and folder the edits were made in, the check of the release, the grant revision it was planned on and
 * whether the checkout is shared with native subagents.
 */
final class ScheduleAdvisoryCheckData extends CommandData
{
    /**
     * @param  string  $runId
     * @param  string  $projectId
     * @param  string  $checkKey
     * @param  int  $grantRevision
     * @param  CheckoutScope  $checkoutScope
     * @param  Option<string>  $checkoutId  none for the linked folder
     */
    public function __construct(
        #[Ulid]
        public readonly string $runId,
        #[Max(26)]
        #[Ulid]
        public readonly string $projectId,
        #[Max(64)]
        public readonly string $checkKey,
        public readonly int $grantRevision,
        public readonly CheckoutScope $checkoutScope,
        #[Max(26)]
        public readonly Option $checkoutId,
    ) {}

    /**
     * The values, checked by their rules.
     *
     * @param  string  $runId
     * @param  string  $projectId
     * @param  string  $checkKey
     * @param  int  $grantRevision
     * @param  CheckoutScope  $checkoutScope
     * @param  string|Option<string>|null  $checkoutId
     * @return static
     */
    public static function new(
        string $runId,
        string $projectId,
        string $checkKey,
        int $grantRevision,
        CheckoutScope $checkoutScope,
        string|Option|null $checkoutId = null,
    ): static {
        return self::validateAndCreate(get_defined_vars());
    }

    /**
     * The folder the edits were made in.
     */
    public function workingFolder(): WorkingFolder
    {
        return new WorkingFolder($this->projectId, $this->checkoutId);
    }
}
