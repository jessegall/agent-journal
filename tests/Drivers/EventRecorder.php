<?php

declare(strict_types=1);

namespace Tests\Drivers;

use App\Engine\Drivers\Accounts\Data\UsageLimitData;
use App\Engine\Drivers\ContextUsage;
use App\Engine\Drivers\Contracts\DriverListener;
use App\Engine\Drivers\DriverOutput;
use App\Engine\Drivers\Dto\ToolFailure;
use App\Engine\Drivers\Enums\DriverOutputType;
use App\Engine\Drivers\Enums\DriverTextType;
use App\Engine\Drivers\HookResponse;
use App\Engine\Drivers\ProviderPatience;
use Override;

/**
 * What a test receives from a running driver.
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
     * The tools that failed, in order.
     *
     * @var list<ToolFailure>
     */
    public array $failedTools = [];

    /**
     * The tokens each report gave, in order.
     *
     * @var list<int>
     */
    public array $tokens = [];

    /**
     * What the context held at each report.
     *
     * @var list<ContextUsage>
     */
    public array $contextUsages = [];

    /**
     * The model each report gave, in order.
     *
     * @var list<string>
     */
    public array $models = [];

    /**
     * The name of the subscription each report gave, in order.
     *
     * @var list<string>
     */
    public array $subscriptions = [];

    /**
     * The limits each report gave, in order.
     *
     * @var list<list<UsageLimitData>>
     */
    public array $usageLimits = [];

    /**
     * Each text the driver wrote word by word: its type, then its pieces.
     *
     * @var list<list<DriverTextType|string>>
     */
    public array $written = [];

    /**
     * How long the run waits for its provider.
     */
    private readonly ProviderPatience $patience;

    public function __construct()
    {
        $this->patience = ProviderPatience::unfollowed();
    }

    #[Override]
    public function patience(): ProviderPatience
    {
        return $this->patience;
    }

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
    public function failTool(ToolFailure $failure): void
    {
        $this->failedTools[] = $failure;
    }

    #[Override]
    public function addTokens(int $tokens): void
    {
        $this->tokens[] = $tokens;
    }

    #[Override]
    public function fillContext(ContextUsage $usage): void
    {
        $this->contextUsages[] = $usage;
    }

    #[Override]
    public function nameSubscription(string $subscription): void
    {
        $this->subscriptions[] = $subscription;
    }

    #[Override]
    public function nameModel(string $model): void
    {
        $this->models[] = $model;
    }

    #[Override]
    public function addUsageLimits(array $limits): void
    {
        $this->usageLimits[] = $limits;
    }

    #[Override]
    public function hook(): HookResponse
    {
        return HookResponse::neutral();
    }
}
