<?php

declare(strict_types=1);

/**
 * The models whose mutations raise no event of their own (MutationEventsTest), each with the reason it cannot be an
 * event source: a save of an event source outside an event unit is refused, so a model the framework itself writes
 * outside any unit stays here.
 */
return [
    'ActorFrame' => 'A state stores its own values after it heard an event; an event of its own would be heard by the states again and store them again.',
    'ToolCard' => 'It is written after every event the states of its actor get; an event of its own would reach them again and write it again.',
];
