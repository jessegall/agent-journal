<?php

declare(strict_types=1);

return [
    // ----------[ Automation ]----------

    'automation.answered' => 'Question answered',
    'automation.example.decisions.name' => 'Log decisions',
    'automation.example.decisions.line' => 'Saves each answer to a document',
    'automation.example.decisions.when' => 'Question answered',
    'automation.example.decisions.text' => "Add the question and the answer to the document Decisions.\nWrite the date and why.",

    // ----------[ Overview ]----------

    'overview.awaited' => '- Question :number (question::id), :time, to your user: :title',

    // ----------[ Domain ]----------

    'domain.description' => 'Answer questions from agents.',
    'domain.title' => 'Questions',

    // ----------[ Actions ]----------

    'actions.answer' => 'Answer',
    'actions.answer_label' => 'Answer',
    'actions.answer_placeholder' => 'Your answer',
    'actions.answered' => 'Question answered',
    'actions.delete_question' => 'Delete “:name”?',
    'actions.deleted' => 'Question deleted',

    // ----------[ Card ]----------

    'card.from_question.label' => 'Question :number',
    'card.needs_answer' => 'Needs answer',

    // ----------[ Chat Menu Extension ]----------

    'chat_menu_extension.open_chat' => 'Open chat',

    // ----------[ Empty Notice ]----------

    'empty_notice.title' => 'No questions yet',

    // ----------[ From Question ]----------

    'from_question.with_meta' => 'Question :number',

    // ----------[ Panel ]----------

    'panel.empty_notice.title' => 'No questions yet',
    'panel.label' => 'Questions',

    // ----------[ Reader ]----------

    'reader.accepted_by' => 'Accepted by :name',
    'reader.answered_by' => 'Answered by :name',
    'reader.asked' => 'Asked',
    'reader.denied_by' => 'Denied by :name',

    // ----------[ Frontend ]----------

    'frontend.exports.card_body.accept' => 'Accept',
    'frontend.exports.card_body.answer' => 'Answer',
    'frontend.exports.card_body.deny' => 'Deny',
    'frontend.exports.card_body.reason' => 'Reason',
    'frontend.shown.couldnt_load' => 'Couldn’t load',
    'frontend.shown.no_longer_available' => 'No longer available',
    'frontend.shown.document' => 'Document',
    'frontend.shown.artifact' => 'Artifact',
    'frontend.shown.file' => 'File',
    'frontend.exports.card_body.not_sent' => 'Not sent',
    'frontend.exports.card_body.own_words' => 'Your answer',
    'frontend.exports.card_body.several' => 'Select all that apply',
    'frontend.exports.card_body.version' => 'Version',
    'frontend.exports.card_body.write_your_answer' => 'Write your answer',

    // ----------[ Landing ]----------

    'landing.line' => '{0} No open questions|{1} 1 open question|[2,*] :count open questions',
    'landing.open' => 'Open',
    'landing.waiting' => 'Needs answer',

    // ----------[ List Item ]----------

    'list_item.from_question.label' => 'Question :number · :title',

    // ----------[ Mcp ]----------

    'mcp.tools.answer.description.answers_an_open' => 'Answers an open question, which ends it.',
    'mcp.tools.answer.description.the_answer' => 'The answer. For what is accepted or denied: the reason, which a denial needs.',
    'mcp.tools.answer.verdict.description' => 'For a question that shows something without choices.',
    'mcp.tools.answer.version.description' => 'The version you answer. Needed for a question that shows something.',
    'mcp.tools.answer.question.description' => 'The id of the question.',
    'mcp.tools.create.answerer.description' => 'Who may answer. user: no agent can. Use it for what cannot be undone, goes outside, costs money or is a promise.',
    'mcp.tools.create.choices.description' => 'The answers the user can choose, the one you recommend first. They can always answer in their own words instead, so offer no choice such as Other.',
    'mcp.tools.create.context.description' => 'What is decided and why it came up.',
    'mcp.tools.create.denied_before' => 'Question :number, ":title", was denied. Is this its next version? Then ask nothing new: call questions_update with question :question and shows. Is it about something else? Say what.',
    'mcp.tools.create.description' => 'Creates a question with the next question number.',
    'mcp.tools.create.label.description' => 'The answer in a few words, which you get back when it is chosen.',
    'mcp.tools.create.note.description' => 'What choosing it means, in one line.',
    'mcp.tools.create.several.description' => 'Whether the user may choose more than one.',
    'mcp.tools.create.shows.description' => 'What you made and want looked at. Without choices the user accepts or denies it. Was it denied? Ask no new question: give the new version with shows of questions_update.',
    'mcp.tools.create.shown.record.description' => 'upload:id, document:id or artifact:id. A file on disk goes in with uploads_create first.',
    'mcp.tools.create.shown.name.description' => 'What it is, in a few words.',
    'mcp.tools.create.title.description' => 'The decision, in a short line.',
    'mcp.tools.delete.description' => 'Deletes a question.',
    'mcp.tools.delete.question.description' => 'The id of the question.',
    'mcp.tools.update.shows.description' => 'A new version of what is shown, after a denial or before an answer. It opens the question again, and the card counts the versions itself.',
    'mcp.tools.update.context.description' => 'What is decided, why it came up and what each option means.',
    'mcp.tools.update.description' => 'Changes a question; what is left out stays.',
    'mcp.tools.update.question.description' => 'The id of the question.',
    'mcp.tools.update.status.description' => 'The new status.',
    'mcp.tools.update.title.description' => 'The decision, in a short line.',
    'mcp.tools.index.description' => 'Lists the questions a page at a time, newest first, with their id, number, title and status.',

    // ----------[ Refused ]----------

    'refused.ended' => 'Question :number is closed and cannot be changed to :status.',
    'refused.for_the_user' => 'Question :number is for the user, who turned off that you answer for your agents. Leave it to them.',
    'refused.newer_version' => 'Version :version came in between. Look at it first.',
    'refused.not_a_record' => ':record is no record. Upload a file with uploads_create, and give the upload:id it answers.',
    'refused.not_denied' => 'Question :number was not denied, so it takes no new version.',
    'refused.not_published' => ':record has no version yet. Publish it with artifacts_publish, then show it.',
    'refused.not_showable' => ':record cannot be shown. A question shows an upload, a document or an artifact.',
    'refused.not_yours' => 'You cannot withdraw question :number. Only who asked it can, or a user who may change it.',
    'refused.picture_too_large' => ':name is larger than 10 MB. Make it smaller and upload it again.',
    'refused.unreadable' => ':record is not there, or you cannot read it.',
    'refused.user_only' => 'Only a user can answer question :number. Leave it to your user. Only who asked it can withdraw it.',
    'refused.without_answer' => 'Question :number has no answer yet. Write an answer first.',
    'refused.too_many_versions' => 'Question :number has had :limit versions. Ask a new question.',
    'refused.without_reason' => 'Question :number: give a reason to deny it.',
    'refused.without_verdict' => 'Question :number is accepted or denied. Say which with verdict.',
    'refused.without_version' => 'Question :number shows something: name the version you answer, now :version.',
    'refused.words_without_version' => 'Question :number shows something: change title or context only with new shows.',

    // ----------[ Status ]----------

    'status.label.answered' => 'Answered',
    'status.label.open' => 'Open',
    'status.label.withdrawn' => 'Withdrawn',

    // ----------[ Verdict ]----------

    'verdict.accepted' => 'Accepted',
    'verdict.denied' => 'Denied',
    'verdict.of_version' => ':verdict version :version',

    // ----------[ Version ]----------

    'version.judged' => ':version · :verdict',
    'version.label' => 'Version :number',

    // ----------[ Switch ]----------

    'switch.answers' => 'Answer subagent questions',
    'switch.answers_off' => 'Don’t answer subagent questions',
    'switch.answers_on' => 'Answer subagent questions',

    // ----------[ Title ]----------

    'title' => 'Questions',

    // ----------[ Scripting ]----------

    'scripting.question_created_payload.inbox_id' => 'The id of the chat the question was asked in; empty outside a chat.',
    'scripting.question_created_payload.number' => 'The number of the question.',
    'scripting.question_created_payload.title' => 'The title of the question.',

    // ----------[ Mark ]----------

    'mark.label' => 'Asked a question',
    'mark.request' => 'Asked a question',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.open' => 'Open',

    // ----------[ Task Wait ]----------

    'task_wait.answer' => 'Answer',
    'task_wait.line' => 'Needs answer',
    'task_wait.over' => 'Question :number is answered',

    // ----------[ Search ]----------

    'search.question' => 'Question',

    // ----------[ Triggers ]----------

    'triggers.answered' => 'Question answered',
    'triggers.happenings.created' => 'Question asked',
];
