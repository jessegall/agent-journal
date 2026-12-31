<?php

declare(strict_types=1);

namespace Domain\Plugins\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Accounts\Contracts\AccountContract;
use App\Engine\Drivers\Accounts\Events\AccountListEvent;
use App\Http\Attributes\ChangedBy;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * An account a review can run on, with its models and efforts and those it starts with.
 */
#[TypeScript]
#[ChangedBy(AccountListEvent::class)]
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
    public static function fromAccount(AccountContract $account): self
    {
        $provider = $account->provider;

        return self::from([
            'value' => $account->id,
            'label' => $account->label,
            'models' => $provider->models()->all(),
            'efforts' => $provider->models()->efforts(),
            'model' => $provider->models()->everydayKey(),
            'effort' => $provider->models()->defaultEffortKey(),
        ]);
    }
}
