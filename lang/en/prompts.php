<?php

declare(strict_types=1);

return [
    // ----------[ Before Command ]----------

    'before_command' => 'before you run :command',

    // ----------[ Before File ]----------

    'before_file' => 'before you write a :endings file',

    // ----------[ Before Mcp Tool ]----------

    'before_mcp_tool' => 'before you use :tool of the :server server',

    // ----------[ Before Tool ]----------

    'before_tool' => 'before you use :tool',

    // ----------[ Message Shown ]----------

    'message_shown' => 'a message you were shown',

    // ----------[ Or ]----------

    'or' => ' or ',

    // ----------[ Disposable Agent ]----------

    'disposable_agent' => 'Reply to the question with JSON in its reply schema, and nothing else.',

    // ----------[ Missing Tool ]----------

    'missing_tool.off' => ':tool belongs to :title, which is off. Do without it, or ask your user to switch it on.',
    'missing_tool.uninstalled' => ':tool belongs to :title, which was uninstalled. Do without it.',

    // ----------[ Refused Call ]----------

    'refused_call' => 'You may not use this tool now.',

    // ----------[ Catching Up ]----------

    'catching_up' => 'The Journal is catching up with what you did before: try again in a moment.',

    // ----------[ Refusals ]----------

    'refusals' => 'Do these first, in this order:',

    // ----------[ Shipped ]----------

    'shipped.propose' => 'Ask your user to change it, and give the words you propose.',

    // ----------[ Words Are Kept ]----------

    'words_are_kept' => 'The user gets what you just wrote: do not repeat it, and do not write about this request. Add only what is new.',

    // ----------[ Outsider ]----------

    'outsider' => ':name, of :journal, outside this journal',
];
