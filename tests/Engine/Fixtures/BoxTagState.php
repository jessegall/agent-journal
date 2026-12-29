<?php

declare(strict_types=1);

namespace Tests\Engine\Fixtures;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Drivers\HookCall;
use App\Engine\Options\Some;
use App\Engine\States\ActorState;
use App\Engine\States\Attributes\Hook;
use App\Engine\States\Attributes\State;
use App\Engine\States\Concerns\HasNoToolRules;
use App\Engine\States\Contracts\ToolRuleSource;
use App\Engine\States\Enums\HookType;
use App\Engine\States\OnDelivery;
use App\Engine\States\StartWithHook;
use App\Engine\States\StateResponse;
use Generator;
use Override;

/**
 * A test state kept once per tag: it counts how often its tag was stocked, starts a note
 * with the tool Note, and ships on the tool Ship only when the tool is let through.
 */
#[State(Actor::class, 'boxes.tag', uniqueBy: new Some(['tag']))]
final class BoxTagState extends ActorState implements ToolRuleSource
{
    use HasNoToolRules;

    /**
     * The start of a box label that tags the box.
     */
    public const string PREFIX = 'tag:';

    /**
     * The tool that ships the tagged boxes when it is let through.
     */
    public const string SHIP_TOOL = 'Ship';

    /**
     * The tool that would ship the tagged boxes but is refused.
     */
    public const string REFUSED_SHIP_TOOL = 'ShipLater';

    /**
     * The tool that starts a note with the same hook call.
     */
    public const string NOTE_TOOL = 'Note';

    public string $tag = '';

    public int $stocked = 1;

    public int $shipped = 0;

    /**
     * Counts the same tag stocked again.
     */
    #[Override]
    public function combine(ActorState $incoming): void
    {
        $this->stocked++;
    }

    // ----------[ Hooks ]----------

    /**
     * @param  HookCall  $call
     * @return Generator<mixed, StateResponse|StartWithHook|OnDelivery>
     */
    #[Hook(HookType::ToolRequested)]
    public function onToolRequested(HookCall $call): Generator
    {
        $toolName = $call->toolName->get();

        if ($toolName === self::NOTE_TOOL) {
            yield new StartWithHook(new BoxNoteState());

            return;
        }

        if ($toolName === self::SHIP_TOOL) {
            yield new OnDelivery($this->ship(...));
        }

        if ($toolName === self::REFUSED_SHIP_TOOL) {
            yield new OnDelivery($this->ship(...));
            yield StateResponse::deny(self::REFUSED_SHIP_TOOL);
        }
    }

    // ----------[ Internals ]----------

    /**
     * Counts a shipment.
     *
     * @return Generator<mixed, never>
     */
    private function ship(): Generator
    {
        $this->shipped++;

        yield from [];
    }
}
