<?php

declare(strict_types=1);

// The texts the Memory domain puts in an agent's context.
return [
    'reminder' => 'Memory: {text}',
    'review' => 'Your context is {percent}% full: weigh every memory again down the memory skill\'s ladder with memories_weigh '
        .'(0 removes one at the next compaction). You may use {left} more tools first.',
    'review_now' => 'Your context is {percent}% full: weigh your memories with memories_weigh now, before anything else.',
];
