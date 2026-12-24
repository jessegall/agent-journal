<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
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
}
