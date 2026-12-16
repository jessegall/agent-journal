<?php

declare(strict_types=1);

namespace Domain\Chat\Dto;

/**
 * What the writer of a chat mark gives with it: the safe muted words anyone in the chat sees beside its line, and the
 * private content its dialog opens for whoever may read it.
 */
final readonly class MarkContent
{
    /**
     * @param  string  $preview  safe words only, such as a memory's number or a skill's name
     * @param  array<string, mixed>  $payload  the private content, sealed with the mark; empty for a line of public facts
     */
    public function __construct(public string $preview = '', public array $payload = []) {}
}
