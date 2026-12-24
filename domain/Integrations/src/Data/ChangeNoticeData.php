<?php

declare(strict_types=1);

namespace Domain\Integrations\Data;

use App\Engine\Actors\Contracts\ActorNameReader;
use App\Engine\Data\JournalData;
use App\Engine\Options\Option;
use App\Http\Data\PageActionData;
use Domain\Integrations\Models\IntegrationAccount;
use Domain\Integrations\Models\IntegrationProposal;
use Domain\Integrations\Models\IntegrationVersion;
use Illuminate\Container\Container;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * Why a change that is being reviewed can no longer be approved: its agent sent a newer one, or the integration changed.
 */
#[TypeScript]
final class ChangeNoticeData extends JournalData
{
    /**
     * @param  string  $text
     * @param  Option<string>  $time  when the integration changed
     * @param  Option<PageActionData>  $next  opens the newer proposal
     */
    public function __construct(
        public readonly string $text,
        public readonly Option $time,
        public readonly Option $next,
    ) {}

    /**
     * What keeps the change from being approved; none when nothing does.
     *
     * @param  IntegrationProposal  $proposal
     * @param  IntegrationAccount  $account
     * @return Option<self>
     */
    public static function findFor(IntegrationProposal $proposal, IntegrationAccount $account): Option
    {
        return $proposal->newerChange()
            ->map(self::ofNewer(...))
            ->orElse(self::findChangeOf($proposal, $account));
    }

    /**
     * The agent sent another change of the same integration.
     */
    private static function ofNewer(IntegrationProposal $newer): self
    {
        $names = Container::getInstance()->make(ActorNameReader::class);

        return self::from([
            'text' => __('integrations.change_review.changed_by', ['name' => $names->nameOf($newer->actor_id)]),
            'next' => PageActionData::post(
                __('integrations.change_review.show_new'),
                route('integrations.proposals.review', $newer->id),
            ),
        ]);
    }

    /**
     * The integration has another version than the one the agent read.
     *
     * @param  IntegrationProposal  $proposal
     * @param  IntegrationAccount  $account
     * @return Option<self>
     */
    private static function findChangeOf(IntegrationProposal $proposal, IntegrationAccount $account): Option
    {
        return $account->versions()
            ->withNumber($account->version)
            ->option()
            ->filter(static fn (IntegrationVersion $version): bool => (
                $proposal->isWaiting() && $version->number !== $proposal->base_version->get()
            ))
            ->map(static fn (IntegrationVersion $version): self => self::from([
                'text' => __('integrations.change_review.you_changed', ['name' => $account->displayName()]),
                'time' => $version->created_at->toIso8601String(),
            ]));
    }
}
