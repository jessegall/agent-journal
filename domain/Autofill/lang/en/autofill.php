<?php

declare(strict_types=1);

return [
    // ----------[ Commands ]----------

    'commands.create_draft.drafter' => 'Drafter',

    // ----------[ Draft ]----------

    'draft.no_account' => 'Add an account first, so an agent can draft.',
    'draft.prompt' => "Fill in a form for me from one sentence. The form is draft :id. Its fields, by name and label:\n:fields\n\nThe sentence: :sentence\n\nFill it with the tool drafts_update. Leave out a field the sentence says nothing about.",
    'draft.unfilled' => 'The agent did not fill the fields. Try another sentence.',

    // ----------[ Draft Refused ]----------

    'draft_refused.not_waiting_here' => 'No form with this id waits for you in this chat.',
    'draft_refused.settled' => 'This form was filled or refused already.',
    'draft_refused.unknown_fields' => 'The form has no field :unknown. Its fields are: :known.',

    // ----------[ Mcp ]----------

    'mcp.tools.update_draft.description' => 'Fills the form you were asked to fill in this chat.',
    'mcp.tools.update_draft.draft.description' => 'The id of the form, as the request names it.',
    'mcp.tools.update_draft.values.description' => 'The text of each field, by the name of the field. Leave out a field you know nothing for.',
];
