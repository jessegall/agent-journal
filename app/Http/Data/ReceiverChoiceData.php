<?php

declare(strict_types=1);

namespace App\Http\Data;

use App\Engine\Data\JournalData;
use App\Engine\Drivers\Data\DriverMarkData;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use App\Engine\Options\Some;
use App\Enums\Icon;
use Spatie\TypeScriptTransformer\Attributes\TypeScript;

/**
 * One agent, user or project a record can go to or be shared with.
 */
#[TypeScript]
final class ReceiverChoiceData extends JournalData
{
    /**
     * @param  string  $value
     * @param  string  $label
     * @param  bool  $isChosen
     * @param  Option<string>  $detail  what stands beside its name, such as the chat of an agent
     * @param  Option<Icon>  $icon
     * @param  Option<DriverMarkData>  $mark  the mark of an agent's driver, in place of the icon
     * @param  bool  $isAgent
     */
    public function __construct(
        public readonly string $value,
        public readonly string $label,
        public readonly bool $isChosen = false,
        public readonly Option $detail = new None(),
        public readonly Option $icon = new None(),
        public readonly Option $mark = new None(),
        public readonly bool $isAgent = false,
    ) {}

    /**
     * An agent with its driver's mark.
     */
    public static function ofAgent(string $value, string $label, string $detail, DriverMarkData $mark): self
    {
        return new self($value, $label, detail: new Some($detail), mark: new Some($mark), isAgent: true);
    }

    /**
     * A user or a project with its icon.
     */
    public static function withIcon(string $value, string $label, Icon $icon): self
    {
        return new self($value, $label, icon: new Some($icon));
    }

    /**
     * The choice, chosen or not.
     */
    public function chosenWhen(bool $isChosen): self
    {
        return clone ($this, ['isChosen' => $isChosen]);
    }

    /**
     * The choice with something beside its name.
     */
    public function withDetail(string $detail): self
    {
        return clone ($this, ['detail' => new Some($detail)]);
    }
}
