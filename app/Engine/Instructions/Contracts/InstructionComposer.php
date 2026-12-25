<?php

declare(strict_types=1);

namespace App\Engine\Instructions\Contracts;

use App\Engine\Actors\Contracts\Actor;
use App\Engine\Instructions;
use App\Engine\Instructions\Dto\Instruction;
use App\Engine\Options\None;
use App\Engine\Options\Option;
use Illuminate\Container\Attributes\Bind;

/**
 * Puts an actor's instructions together into one text: every source's pieces the filters leave, sorted by part and key,
 * each under a line that names it, with the placeholders filled.
 */
#[Bind(Instructions\InstructionComposer::class)]
interface InstructionComposer
{
    /**
     * The pieces the actor reads, in the order it reads them, with the placeholders filled in all but the
     * files its driver reads itself.
     *
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    public function readingOrderFor(Actor $actor): array;

    /**
     * What one source alone gives the actor, in reading order and with the placeholders filled. No other source is asked,
     * such as the one that reads files in the project of the actor.
     *
     * @param  InstructionSource  $source
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    public function readingOrderOf(InstructionSource $source, Actor $actor): array;

    /**
     * A text that is no instruction, such as a help page, with the placeholders filled for its reader. A line with one that
     * nobody fills, or that has no value for the reader, goes.
     *
     * @param  string  $text
     * @param  Option<Actor>  $reader
     * @return string
     */
    public function filled(string $text, Option $reader = new None()): string;

    /**
     * Refuses a text that holds a placeholder nobody fills, naming those that exist.
     */
    public function assertPlaceholdersKnown(string $text): void;

    /**
     * The pieces a new agent would get before any filter, in their order, without the lines that name an agent, its project
     * or what it may use.
     *
     * @param  Actor  $reader
     * @return list<Instruction>
     */
    public function templatePieces(Actor $reader): array;

    /**
     * What each piece the actor gets that a filter may leave out is called, by its key: the journal's, the domains' and the
     * users', in the order of their names.
     *
     * @param  Actor  $actor
     * @return array<string, string>
     */
    public function switchableLabels(Actor $actor): array;

    /**
     * The pieces the journal and the domains ship, the same for every actor, in their order.
     *
     * @param  Actor  $actor
     * @return list<Instruction>
     */
    public function shippedPieces(Actor $actor): array;

    /**
     * What every placeholder stands for, by its key.
     *
     * @return array<string, string>
     */
    public function placeholderDescriptions(): array;
}
