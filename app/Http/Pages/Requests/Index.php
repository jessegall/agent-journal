<?php

declare(strict_types=1);

namespace App\Http\Pages\Requests;

use App\Http\Components\Page\Page;
use App\Http\Components\Stack\Stack;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Index extends Page
{
    protected const string RENDERER = 'pages/requests/Index';

    public function __construct(string $key, string $title, public readonly Stack $body)
    {
        parent::__construct($key, $title);
    }

    public function builtChildren(): iterable
    {
        yield $this->body;
    }
}
