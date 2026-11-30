<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing\Partials;

use App\Http\Components\Component\Component;
use App\Http\Pages\Publication\PublicationBody;
use App\Http\Pages\Sharing\Resolvers\ShareBodyResolver;
use App\Web\Attributes\Resolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Body extends PublicationBody
{
    protected const string RENDERER = 'pages/publication/PublicationBody';

    public function __construct(
        string $key,
        #[Resolver(ShareBodyResolver::class)]
        public readonly Component $shown,
    ) {
        parent::__construct($key);
    }

    protected function shown(): Component
    {
        return $this->shown;
    }
}
