<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Agents suggest titles and text for the forms you fill in, so you only check and adjust them.',
    'domain.title' => 'Autofill',

    // ----------[ Commands ]----------

    'commands.create_draft.drafter' => 'Drafter',

    // ----------[ Draft ]----------

    'draft.no_account' => 'Add an account first so an agent can fill in the form.',
    'draft.prompt' => "Fill in a form for me from one sentence. The form is draft :id. Its fields, by name and label:\n:fields\n\nThe sentence: :sentence\n\nFill it with the tool drafts_update. Leave out a field the sentence says nothing about.",
    'draft.unfilled' => 'The agent could not fill in the form. Try rephrasing.',

    // ----------[ Draft Refused ]----------

    'draft_refused.not_waiting_here' => 'This form is not available in this chat.',
    'draft_refused.settled' => 'This form was already filled in or declined.',
    'draft_refused.unknown_fields' => 'The form has no field :unknown. Its fields are: :known.',

    // ----------[ Mcp ]----------

    'mcp.tools.update_draft.description' => 'Fills the form you were asked to fill in this chat.',
    'mcp.tools.update_draft.draft.description' => 'The id of the form, as the request names it.',
    'mcp.tools.update_draft.values.description' => 'The text of each field, by the name of the field. Leave out a field you know nothing for.',

    // ----------[ Drafting Off ]----------

    'drafting_off.link_label' => 'Connect an account',
    'drafting_off.text' => 'No account connected. Connect an account first.',

    // ----------[ Way ]----------

    'way.label' => 'Ask an agent',
    'way.line' => 'Say what you want; an agent fills in the form for you to check.',
];
