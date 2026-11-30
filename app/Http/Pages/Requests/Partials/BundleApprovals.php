<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests\Partials;

use App\Http\Components\Component\Component;
use App\Http\Components\Component\NativeRenderer;
use App\Processes\Data\BundleListPartData;
use App\Web\Attributes\Deferred;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
#[NativeRenderer]
#[Deferred('review_bundles')]
final class BundleApprovals extends Component
{
    protected const string RENDERER = 'processes/pages/processes/BundleApprovals';

    public function __construct(string $key, public readonly BundleListPartData $props)
    {
        parent::__construct($key);
    }
}
