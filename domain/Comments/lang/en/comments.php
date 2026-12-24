<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Leave remarks on tasks, plans and other records, for you and your agents to read and answer.',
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

    // ----------[ From Comment ]----------

    'from_comment.with_meta' => 'Comment :number',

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

    'refused.quoted_more_than_once' => 'These words stand :count times in the text. Quote more words.',
    'refused.reply_moved' => 'Comment :number is a reply, so it moves with the comment it replies to. Move that comment instead.',
    'refused.reply_on_other_record' => 'Comment :number was moved. Reload and reply again.',
    'refused.reply_resolved' => 'Comment :number is an answer. Resolve the comment that starts the talk: comment::parent.',

    // ----------[ Section ]----------

    'section.link' => '{1} 1 comment|[2,*] :count comments',

    // ----------[ Notice ]----------

    'notice.about' => 'It is about the words “:quote”.',
    'notice.answer' => 'Answer it with comments_create and this comment as parentComment. Read the rest of the talk with comments_index.',
    'notice.subagent' => 'It is on work of your subagent :name, who hears of it too. See to it that one of you does what it says.',
    'notice.written' => ':name wrote :comment on :record: “:text”.',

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
    'frontend.chat.no_answer' => 'No answer yet',
    'frontend.chat.open' => 'Open',
    'frontend.panel.comment' => 'Comment',
    'frontend.panel.empty' => 'No comments yet',
    'frontend.panel.reply' => 'Reply',
    'frontend.panel.resolve' => 'Resolve',
    'frontend.panel.write' => 'Write a comment',
    'frontend.panel.write_reply' => 'Reply to :name',
    'frontend.section.cancel' => 'Cancel',
    'frontend.section.delivered' => 'Delivered to :name',
    'frontend.section.more_answers' => '{1} Show 1 more answer|[2,*] Show :count more answers',
    'frontend.section.older' => 'Show :count older',
    'frontend.section.open_again' => 'Open again',
    'frontend.section.read' => 'Read by :name · :time',
    'frontend.section.resolved_count' => ':count resolved',
    'frontend.section.title' => 'Comments',
    'frontend.section.waiting' => 'Unread',
    'frontend.text.answer' => 'Answer',
    'frontend.text.answer_count' => '{1} 1 answer|[2,*] :count answers',
    'frontend.text.before' => 'Comment before',
    'frontend.text.close' => 'Close',
    'frontend.text.count' => '{1} 1 comment|[2,*] :count comments',
    'frontend.text.gone' => 'Text no longer in document',
    'frontend.text.list_gone' => 'Removed text',
    'frontend.text.list_text' => 'On the text',
    'frontend.text.list_whole' => 'On the whole document',
    'frontend.text.new' => 'Comment on these words',
    'frontend.text.next' => 'Next comment',
    'frontend.text.open' => 'Open the comment',
    'frontend.text.position' => ':position of :count',
    'frontend.text.resolved' => 'Resolved',
    'frontend.text.undo' => 'Undo',
    'frontend.text.write_answer' => 'Write an answer',
    'frontend.text.write_whole' => 'Comment on the whole document',

    // ----------[ List Item ]----------

    'list_item.line' => 'Comment :number',
];
