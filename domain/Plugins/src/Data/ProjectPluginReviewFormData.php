<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Http\Actions\ReaderActionAddress;
use Domain\Plugins\Commands\UpdateProjectPluginReview\UpdateProjectPluginReviewCommand;
use Domain\Plugins\Enums\ReviewTime;
use Domain\Plugins\Models\ProjectPlugin;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * What an owner of the journal approves for the reviews of a project's plugin: whether an agent may review its checks, and
 * on which account, with which model and effort and for how long at most.
 */
#[TypeScript]
final class ProjectPluginReviewFormData extends JournalData
{
    /**
     * @param  bool  $isAllowed
     * @param  string  $href
     * @param  string  $account
     * @param  string  $model
     * @param  string  $effort
     * @param  string  $time
     * @param  list<ReviewAccountData>  $accounts
     * @param  list<ReviewChoiceData>  $times
     */
    public function __construct(
        public readonly bool $isAllowed,
        public readonly string $href,
        public readonly string $account,
        public readonly string $model,
        public readonly string $effort,
        public readonly string $time,
        #[DataCollectionOf(ReviewAccountData::class)]
        public readonly array $accounts,
        #[DataCollectionOf(ReviewChoiceData::class)]
        public readonly array $times,
    ) {}

    /**
     * The form with what was approved last, or the first account as it starts when that one is gone.
     *
     * @param  ProjectPlugin  $choice
     * @param  non-empty-list<ReviewAccountData>  $accounts
     * @return self
     */
    public static function ofChoice(ProjectPlugin $choice, array $accounts): self
    {
        $values = array_column($accounts, 'value');

        $kept = $choice->review_consent
            ->filter(static fn (ReviewConsentData $consent): bool => in_array($consent->accountId, $values, true));

        return self::from([
            'isAllowed' => $kept->isDefined() && $choice->reviewConsent()->isDefined(),
            'href' => ReaderActionAddress::of(UpdateProjectPluginReviewCommand::class, $choice->plugin_id, [
                'projectPlugin' => $choice->id,
                'seenRevision' => $choice->grant_revision,
                ...ReaderActionAddress::QUIET,
            ]),
            'account' => $kept->map(static fn (ReviewConsentData $consent): string => $consent->accountId)
                ->getOrElse($accounts[0]->value),
            'model' => $kept->map(static fn (ReviewConsentData $consent): string => $consent->model)
                ->getOrElse($accounts[0]->model),
            'effort' => $kept->map(static fn (ReviewConsentData $consent): string => $consent->effort)
                ->getOrElse($accounts[0]->effort),
            'time' => (string) $kept->map(static fn (ReviewConsentData $consent): ReviewTime => $consent->time)
                ->getOrElse(ReviewTime::Usual)->value,
            'accounts' => $accounts,
            'times' => ReviewTime::cases(),
        ]);
    }
}
