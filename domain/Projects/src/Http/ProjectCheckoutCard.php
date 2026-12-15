<?php

declare(strict_types=1);

namespace Domain\Projects\Http;

use App\Http\Pages\Contracts\RecordCard;
use Domain\Projects\Data\ProjectCheckoutCardData;
use Domain\Projects\Events\ProjectEvent;
use Domain\Projects\Models\ProjectCheckout;
use Override;

/**
 * The card of an agent's folder in a project, in the chat and its dock.
 */
final readonly class ProjectCheckoutCard implements RecordCard
{
    #[Override]
    public static function recordClass(): string
    {
        return ProjectCheckout::class;
    }

    #[Override]
    public function cardsOf(array $recordIds): array
    {
        $cards = [];

        $checkouts = ProjectCheckout::query()->findMany($recordIds);

        foreach ($checkouts->load('project') as $checkout) {
            $cards[$checkout->id] = ProjectCheckoutCardData::from($checkout);
        }

        return $cards;
    }

    #[Override]
    public static function invalidatedBy(): array
    {
        return [
            ProjectEvent::class,
        ];
    }

    #[Override]
    public function isWaiting(string $recordId): bool
    {
        return false;
    }

    #[Override]
    public static function showsOnlyWhereMarked(): bool
    {
        return false;
    }
}
