<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.label' => 'Comments',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this comment?',
    'actions.deleted' => 'Comment deleted.',

    // ----------[ Attributes ]----------

    'attributes.commentable_record.validate' => 'You cannot comment on a comment. Reply to it instead.',

    // ----------[ Comment Label ]----------

    'comment_label' => 'Comment :number',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'A comment is written on a record, such as a task or a document.',
    'empty_notice.title' => 'No comments yet',

    // ----------[ From Comment ]----------

    'from_comment.with_meta' => 'Comment :number',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a comment with the next comment number.',
    'mcp.tools.create.record.description' => 'The record it is written on, as type:id.',
    'mcp.tools.create.text.description' => 'The remark, in plain words.',
    'mcp.tools.delete.comment.description' => 'The id of the comment.',
    'mcp.tools.delete.description' => 'Deletes a comment.',
    'mcp.tools.update.comment.description' => 'The id of the comment.',
    'mcp.tools.update.description' => 'Changes a comment; what is left out stays.',
    'mcp.tools.update.record.description' => 'The record it is written on, as type:id.',
    'mcp.tools.update.text.description' => 'The remark, in plain words.',

    // ----------[ Navigation ]----------

    'navigation.label' => 'Comments',

    // ----------[ Reader Extension ]----------

    'reader_extension.older' => '{1} 1 older comment is not shown|[2,*] :count older comments are not shown',
    'reader_extension.section' => 'Comments',

    // ----------[ Reader Record ]----------

    'reader_record' => 'On',

    // ----------[ Reader Replies To ]----------

    'reader_replies_to' => 'Reply to',

    // ----------[ Refused ]----------

    'refused.reply_moved' => 'Comment :number answers another comment, so it stays on that comment\'s record. Move the comment it answers instead.',
    'refused.reply_on_other_record' => 'Comment :number is on another record. Reload and reply again.',

    // ----------[ Replies Note ]----------

    'replies_note' => ' · reply to comment :number',

    // ----------[ Reply Form ]----------

    'reply_form.label' => 'Reply',
    'reply_form.placeholder' => 'Write a reply',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Comment :number added.',

    // ----------[ Title ]----------

    'title' => 'Comments',

    // ----------[ To Reader Line ]----------

    'to_reader_line.note' => 'Comment :number:replies',

    // ----------[ Comment Form ]----------

    'comment_form.label' => 'Comment',
    'comment_form.placeholder' => 'Write a comment',
];
