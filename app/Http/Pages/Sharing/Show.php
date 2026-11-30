<?php

declare(strict_types=1);

namespace App\Http\Pages\Sharing;

use App\Http\Components\Page\Page;
use App\Http\Components\Slot\SlotReference;
use App\Http\Pages\Sharing\Partials\Controls;
use App\Http\Pages\Sharing\Partials\Runtime;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Show extends Page
{
    protected const string RENDERER = 'pages/sharing/Show';

    public function __construct(
        string $key,
        string $title,
        public readonly string $state,
        public readonly string $summary,
        public readonly Controls $controls,
        public readonly Runtime $runtime,
        public readonly SlotReference $body,
    ) {
        parent::__construct($key, $title);
    }

    public function builtChildren(): iterable
    {
        yield $this->controls;

        yield $this->runtime;

        yield $this->body;
    }
}
