<?php

declare(strict_types=1);

namespace App\Http\Components\Page;

use App\Http\Components\Layout\LayoutPartData;
use App\Support\Layout\DeclaredLayoutData;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
class RecipePage extends Page
{
    protected const string RENDERER = 'components/Page/RecipePage';

    protected const string TITLE = '';

    public function __construct(string $key, string $title, public readonly LayoutPartData $root)
    {
        parent::__construct($key, $title);
    }

    final public static function showing(DeclaredLayoutData $layout): static
    {
        return static::from([
            'key' => $layout->root->key,
            'title' => static::TITLE,
            'root' => $layout->root,
        ]);
    }

    public function builtChildren(): iterable
    {
        yield $this->root;
    }
}
