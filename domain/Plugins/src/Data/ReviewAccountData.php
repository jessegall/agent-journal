<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Models\Account;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account a review can run on, with its models and efforts and those it starts with.
 */
#[TypeScript]
final class ReviewAccountData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  list<ReviewChoiceData>  $models
     * @param  list<ReviewChoiceData>  $efforts
     * @param  string  $model
     * @param  string  $effort
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        #[DataCollectionOf(ReviewChoiceData::class)]
        public readonly array $models,
        #[DataCollectionOf(ReviewChoiceData::class)]
        public readonly array $efforts,
        public readonly string $model,
        public readonly string $effort,
    ) {}

    /**
     * The choice of the account, as its provider offers it.
     */
    public static function fromAccount(Account $account): self
    {
        $provider = $account->provider;

        return self::from([
            'value' => $account->id,
            'label' => $account->label,
            'models' => array_map(ReviewChoiceData::fromModel(...), $provider->models()),
            'efforts' => array_map(ReviewChoiceData::fromEffort(...), $provider->efforts()),
            'model' => $account->everydayModel()->key(),
            'effort' => $provider->defaultEffort()->key(),
        ]);
    }
}
