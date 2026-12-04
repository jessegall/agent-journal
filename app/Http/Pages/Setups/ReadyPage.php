<?php

declare(strict_types=1);

namespace App\Http\Pages\Setups;

use App\Http\Pages\Attributes\Resolver;
use App\Http\Pages\PageObject;
use App\Http\Pages\Setups\Data\SetupCursorData;
use App\Http\Pages\Setups\Resolvers\SetupCursorResolver;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * The last step of a setup: the owner finishes it here.
 */
#[TypeScript]
final class ReadyPage extends PageObject
{
    public const string COMPONENT = 'setups/Ready';

    public string $title;

    public string $line;

    public string $finishLabel;

    public function __construct(
        #[Resolver(SetupCursorResolver::class)]
        public readonly SetupCursorData $cursor,
    ) {
        $this->title = 'You are all set';
        $this->line = 'You can add more projects anytime from Projects.';
        $this->finishLabel = 'Finish setup';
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
