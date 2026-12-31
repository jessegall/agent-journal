<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Comment on tasks, plans and more',
    'domain.title' => 'Comments',

    // ----------[ Actions ]----------

    'actions.delete_question' => 'Delete this comment?',
    'actions.deleted' => 'Comment deleted',

    // ----------[ Attributes ]----------

    'attributes.commentable_record.validate' => 'You cannot comment on a comment. Reply to it instead.',

    // ----------[ Comment Label ]----------

    'comment_label' => 'Comment :number',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'Comments on tasks, documents and more',
    'empty_notice.title' => 'No comments yet',

    // ----------[ Mcp ]----------

    'mcp.tools.create.description' => 'Creates a comment with the next comment number.',
    'mcp.tools.create.parent_comment.description' => 'The comment this answers, as comment:id. The answer goes on the same record, so leave the record out.',
    'mcp.tools.create.quote.description' => 'The words of the record the comment is about, exactly as they stand there and enough of them that they stand there once. Leave it out for a comment on the whole.',
    'mcp.tools.create.record.description' => 'The record it is written on, as type:id. Needed unless it answers a comment.',
    'mcp.tools.create.text.description' => 'The remark, in plain words.',
    'mcp.tools.delete.comment.description' => 'The id of the comment.',
    'mcp.tools.delete.description' => 'Deletes a comment.',
    'mcp.tools.update.comment.description' => 'The id of the comment.',
    'mcp.tools.update.description' => 'Changes a comment; what is left out stays.',
    'mcp.tools.update.is_resolved.description' => 'Whether what the comment asks is dealt with. Only for the comment that starts a talk; its answers go with it.',
    'mcp.tools.update.record.description' => 'The record it is written on, as type:id.',
    'mcp.tools.update.text.description' => 'The remark, in plain words.',
    'mcp.tools.index.description' => 'Lists the comments a page at a time, newest first, with their id, number, the record they are on and their text.',

    // ----------[ Reader Extension ]----------

    'reader_extension.section' => 'Comments',

    // ----------[ Reader Record ]----------

    'reader_record' => 'On',

    // ----------[ Reader Replies To ]----------

    'reader_replies_to' => 'Reply to',

    // ----------[ Refused ]----------

    'refused.message_closed' => 'This message was deleted, or you can’t write in its chat.',
    'refused.quote_not_found' => 'These words are not in the text. Quote them exactly as they appear, or leave the quote out.',
    'refused.quoted_more_than_once' => 'This text appears :count times. Quote more of it.',
    'refused.record_closed' => 'This record does not exist or you can’t open it.',
    'refused.reply_moved' => 'Comment :number is a reply, so it moves with the comment it replies to. Move that comment instead.',
    'refused.reply_on_other_record' => 'Comment :number was moved. Reload and reply again.',
    'refused.reply_resolved' => 'Comment :number is a reply. Resolve the first comment instead: comment::parent.',

    // ----------[ Section ]----------

    'section.link' => '{1} 1 comment|[2,*] :count comments',

    // ----------[ Reply Form ]----------

    'reply_form.label' => 'Reply',
    'reply_form.placeholder' => 'Write a reply',

    // ----------[ Resource ]----------

    'resource.action_notice' => 'Comment :number added',

    // ----------[ Title ]----------

    'title' => 'Comments',

    // ----------[ Comment Form ]----------

    'comment_form.label' => 'Comment',
    'comment_form.placeholder' => 'Write a comment',

    // ----------[ Filters ]----------

    'filters.list.label.all' => 'All',
    'filters.list.label.threads' => 'Threads',
    'filters.list.label.replies' => 'Replies',

    // ----------[ Frontend ]----------

    'frontend.chat.about' => 'Comment on :record',
    'frontend.chat.comment_on' => 'Comment on',
    'frontend.chat.less' => 'Show less',
    'frontend.chat.more' => 'Show all',
    'frontend.chat.no_answer' => 'No reply yet',
    'frontend.chat.show_more' => '{1} Show 1 more|[2,*] Show :count more',
    'frontend.panel.comment' => 'Comment',
    'frontend.panel.empty' => 'No comments yet',
    'frontend.panel.reply' => 'Reply',
    'frontend.panel.resolve' => 'Resolve',
    'frontend.panel.write' => 'Write a comment',
    'frontend.panel.write_reply' => 'Reply to :name',
    'frontend.section.delivered' => 'Delivered to :name',
    'frontend.section.more_answers' => '{1} Show 1 more reply|[2,*] Show :count more replies',
    'frontend.section.older' => 'Show :count older',
    'frontend.section.open_again' => 'Reopen',
    'frontend.section.read' => 'Read by :name · :time',
    'frontend.section.resolved_count' => ':count resolved',
    'frontend.section.title' => 'Comments',
    'frontend.section.waiting' => 'Unread',
    'frontend.text.answer' => 'Reply',
    'frontend.text.before' => 'Previous comment',
    'frontend.text.count' => '{1} 1 comment|[2,*] :count comments',
    'frontend.text.gone' => 'Text deleted',
    'frontend.text.list_gone' => 'On deleted text',
    'frontend.text.list_text' => 'On selected text',
    'frontend.text.list_whole' => 'General',
    'frontend.text.new' => 'Comment',
    'frontend.text.next' => 'Next comment',
    'frontend.text.open' => 'Open comment',
    'frontend.text.position' => ':position of :count',
    'frontend.text.resolved' => 'Resolved',
    'frontend.text.undo' => 'Undo',
    'frontend.text.write_answer' => 'Write a reply',
    'frontend.text.write_whole' => 'Write a general comment',

    // ----------[ List Item ]----------

    'list_item.line' => 'Comment :number',
    'list_item.reply_line' => 'Comment :number · Reply',

    // ----------[ Search ]----------

    'search.comment' => 'Comment',
];
