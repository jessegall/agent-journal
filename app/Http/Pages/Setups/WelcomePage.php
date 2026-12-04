<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The first step of the welcome setup: a greeting and the one way on.
 */
#[TypeScript]
final class WelcomePage extends PageObject
{
    public const string COMPONENT = 'setups/Welcome';

    public string $title;

    public string $line;

    public string $choice;

    public string $choiceLabel;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
    ) {
        $this->title = 'Welcome to your journal';
        $this->line = 'Connect a project to get started.';
        $this->choice = 'continue';
        $this->choiceLabel = 'Get started';
    }

    public function component(): string
    {
        return self::COMPONENT;
    }

    protected function tabTitle(): string
    {
        return $this->title;
    }
}
