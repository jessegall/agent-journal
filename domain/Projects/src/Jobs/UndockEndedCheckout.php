<?php

declare(strict_types=1);

namespace Domain\Projects\Jobs;

use App\Engine\Bus\Attributes\DisplayOnly;
use App\Engine\Bus\Contracts\Job;
use App\Engine\Domains\Attributes\RequiresOptionalDomain;
use App\Engine\Records\RecordReference;
use Domain\Chat\ChatDomain;
use Domain\Chat\Contracts\ChatApi;
use Domain\Projects\Models\ProjectCheckout;

/**
 * Closes the cards of a checkout its agent no longer works in, in every chat.
 */
#[DisplayOnly]
#[RequiresOptionalDomain(ChatDomain::class)]
final readonly class UndockEndedCheckout implements Job
{
    public function __construct(public string $checkoutId) {}

    /**
     * Closes every card of the checkout.
     */
    public function handle(ChatApi $chat): void
    {
        $chat->undockRecord(RecordReference::to(ProjectCheckout::class, $this->checkoutId));
    }
}
