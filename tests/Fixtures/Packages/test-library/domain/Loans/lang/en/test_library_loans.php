<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Keeps who has which book.',
    'domain.title' => 'Loans',

    // ----------[ Empty ]----------

    'empty.text' => 'Lend one',
    'empty.title' => 'No loans',

    // ----------[ Filters ]----------

    'filters.all' => 'All',
    'filters.free' => 'Unassigned',

    // ----------[ Goal ]----------

    'goal.brief' => 'Check the return of :title and record the receipt on loan :id.',
    'goal.label' => 'Loan · :title',

    // ----------[ Ledger ]----------

    'ledger' => 'Ledger',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Loans',

    // ----------[ Position ]----------

    'position.ahead' => '{0} :name · 0 ahead|[1,*] :name · :count ahead',
    'position.current' => ':holder is :doing.',

    // ----------[ Prompts ]----------

    'prompts.request_cancelled' => 'Nobody wants loan :id back any more. Leave it.',
    'prompts.return_loan' => 'See :title returned, then call test_library_loans_return (test_library_loan::id).',

    // ----------[ Record ]----------

    'record.open_label' => 'Open loans',

    // ----------[ Refused ]----------

    'refused.not_held' => 'You do not have this loan.',
    'refused.not_requested' => 'Nobody asked for this book back.',
    'refused.priority' => 'Priority goes from 0 to 50.',
    'refused.reason_too_long' => 'A reason holds at most 200 characters.',
    'refused.taken' => 'Another agent has this loan.',

    // ----------[ Settings ]----------

    'settings.agents_choose' => 'Let agents choose loans',
    'settings.agents_choose_line' => 'Agents pick loans themselves.',
    'settings.days' => 'days',
    'settings.loan_days' => 'Days a loan lasts',
    'settings.loan_days_line' => 'How long a book may be kept.',

    // ----------[ Title ]----------

    'title' => 'Loans',

    // ----------[ Tools ]----------

    'tools.add.description' => 'Lends a book from a shelf.',
    'tools.add.shelf' => 'The id of the shelf.',
    'tools.add.title' => 'The title of the book.',
    'tools.index.description' => 'Lists the loans.',
    'tools.pause.description' => 'Pauses the work on a loan with a reason, or has it go on without one.',
    'tools.pause.loan' => 'The id of the loan.',
    'tools.pause.reason' => 'Why it waits; leave it out to go on.',
    'tools.position.description' => 'Says for each loan how much its agent does first.',
    'tools.position.loans' => 'The ids of the loans, 100 at most.',
    'tools.request.description' => 'Asks for the book of a loan back, as a goal an agent is given.',
    'tools.request.loan' => 'The id of the loan.',
    'tools.request.priority' => 'From 0 to 50, 20 when left out.',
    'tools.return.description' => 'Notes that the book of your loan came back.',
    'tools.return.loan' => 'The id of the loan.',

    // ----------[ Way ]----------

    'way' => 'Loans',
];
