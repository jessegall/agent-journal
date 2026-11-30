<?php

declare(strict_types=1);

namespace App\Http\Components\Notice;

use App\Http\Components\Component\Component;
use App\Http\Components\Notice\Enums\NoticeTone;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class Notice extends Component
{
    protected const string RENDERER = 'components/Notice/Notice';

    public function __construct(
        string $key,
        public readonly string $title,
        public readonly NoticeTone $tone = NoticeTone::Neutral,
    ) {
        parent::__construct($key);
    }
}
