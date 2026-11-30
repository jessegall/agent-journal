<?php

declare(strict_types=1);

namespace App\Http\Pages\Login;

use App\Http\Components\Page\Page;
use App\Http\Pages\Login\Partials\SignInForm;
use App\Web\Creation\Buildable;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

#[TypeScript]
final class Show extends Page
{
    /** @use Buildable<ShowFields> */
    use Buildable;

    protected const string FIELDS = ShowFields::class;

    protected const string RENDERER = 'pages/login/Show';

    public function __construct(string $key, string $title, public readonly SignInForm $body)
    {
        parent::__construct($key, $title);
    }

    public function builtChildren(): iterable
    {
        yield $this->body;
    }
}
