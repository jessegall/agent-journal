<?php

declare(strict_types=1);

/**
 * The models whose mutations raise no event of their own (MutationEventsTest), each with the reason it cannot be an
 * event source: a save of an event source outside an event unit is refused, so a model the framework itself writes
 * outside any unit stays here.
 */
return [
    'PendingFactDelivery' => 'The journal writes a durable delivery while a unit takes its facts and claims and closes it after the commit, outside any unit; its events would be facts about delivering facts.',
    'RoutineAttempt' => 'The routine engine claims, settles and retries its own records in plain transactions outside any event unit, between the steps of a routine; their events would be facts about running routines.',
    'RoutineEntry' => 'The routine engine claims, settles and retries its own records in plain transactions outside any event unit, between the steps of a routine; their events would be facts about running routines.',
    'RoutineRun' => 'The routine engine claims, settles and retries its own records in plain transactions outside any event unit, between the steps of a routine; their events would be facts about running routines.',
    'RoutineUpdate' => 'The routine engine claims, settles and retries its own records in plain transactions outside any event unit, between the steps of a routine; their events would be facts about running routines.',
    'User' => 'Laravel\'s guard and Fortify save the user outside any unit: the remember token at sign-in, the verified email, the two-factor secret and the passkeys.',
];
