<?php

declare(strict_types=1);

namespace App\Http\View\Runtimes;

use App\Processes\Data\RuntimeEntryData;
use App\Processes\Data\RuntimeStatus;
use App\Sessions\Contracts\RuntimeResolver;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\LaravelData\Attributes\FromContainer;
use Spatie\LaravelData\Attributes\Hidden;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Lazy;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The Runtimes page: the first fifty runtimes, each with its newest driver requests.
 */
#[TypeScript]
final class RuntimesPage extends Data
{
    private const int RUNTIMES = 50;

    private const int REQUESTS_EACH = 20;

    /** @var list<RuntimeEntryData> */
    #[DataCollectionOf(RuntimeEntryData::class)]
    public readonly Lazy|array $runtimes;

    public function __construct(
        // ----------[ Dependencies ]----------

        #[Hidden, FromContainer(RuntimeResolver::class)]
        public readonly RuntimeResolver $resolver,
    ) {
        $this->runtimes = Lazy::closure(fn () => $this->resolveRuntimes());
    }

    // ----------[ Resolvers ]----------

    /**
     * @return list<RuntimeEntryData>
     */
    private function resolveRuntimes(): array
    {
        return array_map(fn (RuntimeStatus $status) => RuntimeEntryData::from([
            'status' => $status,
            'requests' => $this->resolver->requestsOf($status->sessionId, self::REQUESTS_EACH),
        ]), $this->resolver->page(1, self::RUNTIMES));
    }
}
