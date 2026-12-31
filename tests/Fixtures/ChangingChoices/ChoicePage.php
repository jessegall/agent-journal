<?php

declare(strict_types=1);

namespace Tests\Fixtures\ChangingChoices;

use App\Http\Attributes\DataResolver;
use Inertia\LiveProp;
use Spatie\LaravelData\Support\Lazy\ClosureLazy;

final class ChoicePage
{
    public ClosureLazy|ChoiceData $once;

    public ClosureLazy|FormData $deep;

    #[DataResolver(ChoiceData::class, reloadSignals: [FormData::class])]
    public LiveProp|ChoiceData $other;

    /**
     * @var LiveProp|list<ChoiceData>
     */
    #[DataResolver(ChoiceData::class, reloadSignals: [ChoiceEvent::class])]
    public LiveProp|array $kept;
}
