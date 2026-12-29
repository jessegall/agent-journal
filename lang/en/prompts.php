<?php

declare(strict_types=1);

return [
    // ----------[ Disposable Agent ]----------

    'disposable_agent' => 'Reply to the question with JSON in its reply schema, and nothing else.',

    // ----------[ Missing Tool ]----------

    'missing_tool.off' => ':tool belongs to :title, which is off. Do without it, or ask your user to switch it on.',
    'missing_tool.uninstalled' => ':tool belongs to :title, which was uninstalled. Do without it.',

    // ----------[ Refused Call ]----------

    'refused_call' => 'You may not use this tool now.',

    // ----------[ Refusals ]----------

    'refusals' => 'Do these first, in this order:',

    // ----------[ Shipped ]----------

    'shipped.propose' => 'Ask your user to change it, and give the words you propose.',

    // ----------[ Words Are Kept ]----------

    'words_are_kept' => 'The user gets what you just wrote: do not repeat it, and do not write about this request. Add only what is new.',
];
