<?php

declare(strict_types=1);

namespace Domain\Integrations\Http\Resolvers;

use App\Http\Pages\Contracts\PageResolver;
use App\Http\Requests\DialogRequest;
use Domain\Integrations\Data\ReadActionData;
use Domain\Integrations\Data\ReviewedActionItemData;
use Domain\Integrations\Data\ReviewedActionListData;
use Domain\Integrations\Http\Requests\ActionSearchRequest;
use Domain\Integrations\Support\OutsideText;
use Domain\Integrations\Support\ServiceDraftCache;
use Override;

/**
 * Searches the actions of the service under review, those that can be done first.
 *
 * @implements PageResolver<ReviewedActionListData>
 */
final readonly class ReviewedActionsResolver implements PageResolver
{
    /**
     * The most actions shown at once.
     */
    private const int SHOWN_LIMIT = 100;

    public function __construct(
        private DialogRequest $dialog,
        private ActionSearchRequest $search,
        private ServiceDraftCache $drafts,
    ) {}

    /**
     * The actions that hold the words.
     */
    #[Override]
    public function resolve(): ReviewedActionListData
    {
        $draft = $this->drafts->get($this->dialog->recordId());
        $choice = $draft->choice();
        $items = [];

        foreach (array_filter($draft->reading->actions, $this->isFound(...)) as $action) {
            $items[] = ReviewedActionItemData::from([
                'key' => $action->key,
                'label' => $action->label,
                'line' => $action->detail,
                'reason' => $action->reasonWith($choice),
            ]);
        }

        usort($items, static fn (ReviewedActionItemData $first, ReviewedActionItemData $second): int => (
            $first->reason->isDefined() <=> $second->reason->isDefined()
        ));

        $text = count($items) > self::SHOWN_LIMIT ? 'integrations.review.found_more' : 'integrations.review.found';

        return ReviewedActionListData::from([
            'items' => array_slice($items, 0, self::SHOWN_LIMIT),
            'line' => trans_choice($text, count($items), ['shown' => self::SHOWN_LIMIT]),
        ]);
    }

    /**
     * Whether the action holds the words searched for.
     */
    private function isFound(ReadActionData $action): bool
    {
        return OutsideText::holds("{$action->label} {$action->detail} {$action->key}", $this->search->words());
    }
}
