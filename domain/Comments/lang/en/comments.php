<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Leave remarks on tasks, plans and other records, for you and your agents to read and answer.',
    'domain.title' => 'Comments',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this comment?',
    'actions.deleted' => 'Comment deleted.',

    // ----------[ Attributes ]----------

    'attributes.commentable_record.validate' => 'You cannot comment on a comment. Reply to it instead.',

    // ----------[ Comment Label ]----------

    'comment_label' => 'Comment :number',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Comments on tasks, documents and more show here.',
    'empty_notice.title' => 'No comments yet',

    // ----------[ From Comment ]----------

    'from_comment.with_meta' => 'Comment :number',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a comment with the next comment number.',
    'mcp.tools.create.quote.description' => 'The words of the record the comment is about, exactly as they stand there. Leave it out for a comment on the whole.',
    'mcp.tools.create.record.description' => 'The record it is written on, as type:id.',
    'mcp.tools.create.text.description' => 'The remark, in plain words.',
    'mcp.tools.delete.comment.description' => 'The id of the comment.',
    'mcp.tools.delete.description' => 'Deletes a comment.',
    'mcp.tools.update.comment.description' => 'The id of the comment.',
    'mcp.tools.update.description' => 'Changes a comment; what is left out stays.',
    'mcp.tools.update.record.description' => 'The record it is written on, as type:id.',
    'mcp.tools.update.text.description' => 'The remark, in plain words.',
    'mcp.tools.index.description' => 'Lists the comments a page at a time, newest first, with their id, number, the record they are on and their text.',

    // ----------[ Reader Extension ]----------

    'reader_extension.older' => '{1} 1 older comment hidden|[2,*] :count older comments hidden',
    'reader_extension.section' => 'Comments',

    // ----------[ Reader Record ]----------

    'reader_record' => 'On',

    // ----------[ Reader Replies To ]----------

    'reader_replies_to' => 'Reply to',

    // ----------[ Refused ]----------

    'refused.reply_moved' => 'Comment :number is a reply, so it moves with the comment it replies to. Move that comment instead.',
    'refused.reply_on_other_record' => 'Comment :number was moved. Reload and reply again.',

    // ----------[ Reply Form ]----------

    'reply_form.label' => 'Reply',
    'reply_form.placeholder' => 'Write a reply',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Comment :number added.',

    // ----------[ Title ]----------

    'title' => 'Comments',

    // ----------[ To Reader Line ]----------

    'to_reader_line.note' => 'Comment :number',
    'to_reader_line.reply_note' => 'Comment :number · reply to comment :replied',

    // ----------[ Comment Form ]----------

    'comment_form.label' => 'Comment',
    'comment_form.placeholder' => 'Write a comment',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.threads' => 'Threads',
    'filters.list.label.replies' => 'Replies',

    // ----------[ Frontend ]----------

    'frontend.panel.comment' => 'Comment',
    'frontend.panel.empty' => 'No comments yet',
    'frontend.panel.reply' => 'Reply',
    'frontend.panel.resolve' => 'Resolve',
    'frontend.panel.write' => 'Write a comment',
    'frontend.panel.write_reply' => 'Reply to :name',

    // ----------[ List Item ]----------

    'list_item.line' => 'Comment :number',
];
