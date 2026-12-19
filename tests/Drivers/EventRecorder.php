<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;
use Override;

/**
 * What a test receives from a running program.
 */
class EventRecorder implements DriverListener
{
    /**
     * @var list<string>
     */
    public array $texts = [];

    /**
     * @var list<DriverOutputType>
     */
    public array $turnEnds = [];

    /**
     * The tokens each report gave, in order.
     *
     * @var list<int>
     */
    public array $tokens = [];

    /**
     * Each text the program wrote word by word: its type, then its pieces.
     *
     * @var list<list<DriverTextType|string>>
     */
    public array $written = [];

    #[Override]
    public function output(DriverOutput $output): void
    {
        if ($output->type->is(DriverOutputType::Text)) {
            $this->texts[] = $output->text->getOrElse('');

            return;
        }

        $this->turnEnds[] = $output->type;

        $this->texts[] = $output->text->getOrElse('');
    }

    #[Override]
    public function startText(DriverTextType $type): void
    {
        $this->written[] = [$type];
    }

    #[Override]
    public function addWords(string $words): void
    {
        $this->written[array_key_last($this->written)][] = $words;
    }

    #[Override]
    public function finishText(): void {}

    #[Override]
    public function addTokens(int $tokens): void
    {
        $this->tokens[] = $tokens;
    }

    #[Override]
    public function hook(): HookResponse
    {
        return HookResponse::neutral();
    }
}
