<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Sharing\Data\ShareMemberData;
use Spatie\LaravelData\Attributes\DataCollectionOf;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Details extends Component
{
    protected const string RENDERER = 'pages/sharing/partials/Details';

    /** @param list<ShareMemberData> $members */
    public function __construct(
        string $key,
        public readonly string $state,
        public readonly string $recordType,
        public readonly string|null $gateway,
        public readonly string $expires,
        #[DataCollectionOf(ShareMemberData::class)]
        public readonly array $members,
    ) {
        parent::__construct($key);
    }
}
