<?php

declare(strict_types=1);

namespace App\Engine\Triggers\Data;

use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Engine\Triggers\Attributes\TriggerInput;
use App\Engine\Triggers\Contracts\NamesMoment;
use App\Engine\Triggers\Enums\TriggerInputType;
use Override;
use Spatie\LaravelData\Attributes\Validation\Max;
use Spatie\LaravelData\Attributes\Validation\Regex;
use Spatie\LaravelData\Attributes\Validation\Required;

/**
 * The tool of an MCP server outside the journal that is held back.
 */
final class BeforeMcpToolConditionData extends TriggerConditionData implements NamesMoment
{
    public const string KEY = 'mcp.before';

    /**
     * The names a server and a tool of one can have, the journal's own server left out.
     */
    private const string SERVER = '/\A(?!journal\z)[A-Za-z0-9_.-]+\z/';

    public function __construct(
        #[Required, Max(80), Regex(self::SERVER)]
        #[TriggerInput('core.triggers.fields.server', TriggerInputType::Text, isCode: true, isExample: true)]
        public readonly string $server,
        #[Required, Max(120), Regex('/\A[A-Za-z0-9_.-]+\z/')]
        #[TriggerInput('core.triggers.fields.tool', TriggerInputType::Text, isCode: true, isExample: true)]
        public readonly string $tool,
    ) {
        parent::__construct(self::KEY);
    }

    /**
     * The name a driver gives the tool in a hook.
     */
    public function hookName(): string
    {
        return "mcp__{$this->server}__{$this->tool}";
    }

    /**
     * {@inheritDoc}
     *
     * @return Option<string>
     */
    #[Override]
    public function summary(): Option
    {
        return new Some("{$this->server} {$this->tool}");
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function momentPrompt(): string
    {
        return __('core.prompts.before_mcp_tool', [
            'server' => $this->server,
            'tool' => $this->tool,
        ]);
    }

    /**
     * {@inheritDoc}
     */
    #[Override]
    public function chips(): array
    {
        return [new TriggerChipData("{$this->server} · {$this->tool}", true)];
    }
}
