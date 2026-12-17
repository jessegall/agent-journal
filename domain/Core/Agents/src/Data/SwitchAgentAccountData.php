<?php

declare(strict_types=1);

namespace Domain\Core\Agents\Data;

use App\Engine\Data\JournalData;
use Spatie\LaravelData\Attributes\Validation\Max;

/**
 * The model and effort an agent goes on with, by the names its new account's program gives them.
 */
final class SwitchAgentAccountData extends JournalData
{
    /**
     * @param  string  $model
     * @param  string  $effort
     * @param  bool  $isHandover  whether the agent moves to the journal's own driver of the account, as when the place it
     *                            worked in, such as a terminal chat, is closed for good
     */
    public function __construct(
        #[Max(64)]
        public readonly string $model,
        #[Max(16)]
        public readonly string $effort,
        public readonly bool $isHandover = false,
    ) {}
}
