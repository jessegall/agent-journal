<?php

declare(strict_types=1);

return [
    // ----------[ Domain ]----------

    'domain.description' => 'Where messages between you and your agents arrive and are read.',
    'domain.title' => 'Inboxes',

    // ----------[ Empty Notice ]----------

    'empty_notice.text' => 'An inbox holds the messages between you and your agents.',
    'empty_notice.title' => 'No inboxes yet',

    // ----------[ Filters ]----------

    'filters.file.label.all' => 'All',
    'filters.file.label.code' => 'Code',
    'filters.file.label.documents' => 'Documents',
    'filters.file.label.images' => 'Images',
    'filters.file.label.other' => 'Other',
    'filters.message_list.label.all' => 'All',
    'filters.message_list.label.replies' => 'Replies',

    // ----------[ Inbox ]----------

    'inbox.reader_meta' => 'Inbox',

    // ----------[ Inbox Actions ]----------

    'inbox_actions.delete_question' => 'Delete this inbox?',
    'inbox_actions.deleted' => 'Inbox deleted.',

    // ----------[ Inbox Form ]----------

    'inbox_form.write' => 'Write a message',
    'inbox_form.write_form.label' => 'Message',
    'inbox_form.write_form.placeholder' => 'Write a message',
    'inbox_form.write_form.submit' => 'Send',
    'inbox_form.write_form.title' => 'Write to :label',

    // ----------[ Inbox Members ]----------

    'inbox_members.title' => 'Members',

    // ----------[ Inbox Messages ]----------

    'inbox_messages.title' => 'Messages',
    'inbox_messages.line_note' => ':author · Message :number',

    // ----------[ Inbox Refused ]----------

    'inbox_refused.already_member' => ':actor_id is already a member of inbox :inbox_id.',
    'inbox_refused.not_member' => ':actor_id is not a member of inbox :inbox_id.',
    'inbox_refused.presented_to_another' => 'Messages can only be shown to the agent of the run that showed them.',
    'inbox_refused.upload_shared' => 'File :upload_id is already shared.',

    // ----------[ Inbox Resource ]----------

    'inbox_resource.action_notice' => ':label saved.',

    // ----------[ Mcp ]----------

    'mcp.tools.add_inbox_member.description' => 'Adds an actor to an inbox.',
    'mcp.tools.add_inbox_member.inbox.description' => 'The id of the inbox.',
    'mcp.tools.add_inbox_member.member.description' => 'The id of the actor.',
    'mcp.tools.add_message_reaction.description' => 'Reacts to a message with one emoji of the journal set.',
    'mcp.tools.create_inbox.description' => 'Creates an inbox, with its first members.',
    'mcp.tools.create_inbox.label.description' => 'The inbox\'s label.',
    'mcp.tools.create_inbox.members.description' => 'The ids of the actors in the inbox from the start.',
    'mcp.tools.create_message.body.description' => 'The text of the message.',
    'mcp.tools.create_message.description' => 'Writes a message in an inbox.',
    'mcp.tools.create_message.inbox.description' => 'The id of the inbox.',
    'mcp.tools.create_message.label' => 'Wrote a message',
    'mcp.tools.create_message.replies_to_message.description' => 'The id of the message this one answers on purpose. Leave it out for a message that answers none; the reply your turn ends with answers the messages you were shown by itself.',
    'mcp.tools.delete_inbox.description' => 'Deletes an inbox with its members and messages.',
    'mcp.tools.delete_inbox.inbox.description' => 'The id of the inbox.',
    'mcp.tools.delete_message.description.deletes_a_message' => 'Deletes a message.',
    'mcp.tools.delete_message.description.the_id_of' => 'The id of the message.',
    'mcp.tools.delete_message.inbox.description' => 'The id of the inbox.',
    'mcp.tools.message_reaction.description' => 'The id of the message.',
    'mcp.tools.message_reaction.inbox.description' => 'The id of the inbox.',
    'mcp.tools.message_reaction.reaction.description' => 'The emoji.',
    'mcp.tools.read_message.description.opens_a_message' => 'Opens a message, which records you as its reader.',
    'mcp.tools.read_message.description.the_id_of' => 'The id of the message.',
    'mcp.tools.read_message.inbox.description' => 'The id of the inbox.',
    'mcp.tools.remove_inbox_member.description' => 'Removes an actor from an inbox.',
    'mcp.tools.remove_inbox_member.inbox.description' => 'The id of the inbox.',
    'mcp.tools.remove_inbox_member.member.description' => 'The id of the actor.',
    'mcp.tools.remove_message_reaction.description' => 'Takes back your reaction to a message.',
    'mcp.tools.remove_message_reader.description.marks_a_message' => 'Marks a message unread again for you.',
    'mcp.tools.remove_message_reader.description.the_id_of' => 'The id of the message.',
    'mcp.tools.remove_message_reader.inbox.description' => 'The id of the inbox.',
    'mcp.tools.update_inbox.description' => 'Changes an inbox\'s label.',
    'mcp.tools.update_inbox.inbox.description' => 'The id of the inbox.',
    'mcp.tools.update_inbox.label.description' => 'The inbox\'s label.',
    'mcp.tools.update_message.body.description' => 'The text of the message.',
    'mcp.tools.update_message.description.changes_the_text' => 'Changes the text of a message you wrote.',
    'mcp.tools.update_message.description.the_id_of' => 'The id of the message.',
    'mcp.tools.update_message.inbox.description' => 'The id of the inbox.',
    'mcp.tools.read_upload.description' => 'Reads a file given in one of your inboxes: a text file as text, an image or a sound as itself. Use it for a file a message names by this tool.',
    'mcp.tools.read_upload.inbox.description' => 'The id of the inbox the file was given in.',
    'mcp.tools.read_upload.unreadable' => 'A file of type :mime_type cannot be given through this tool. Ask the sender for a text or image version.',
    'mcp.tools.read_upload.upload.description' => 'The id of the file.',
    'mcp.tools.update_upload.description' => 'Moves a file given in one of your inboxes to the shared folder, where every agent finds it under /uploads/shared.',
    'mcp.tools.update_upload.inbox.description' => 'The id of the inbox the file was given in.',
    'mcp.tools.update_upload.upload.description' => 'The id of the file.',
    'mcp.tools.index_messages.description' => 'Lists the messages of an inbox a page at a time: those you have not read first, in the order they came, then the newest.',
    'mcp.tools.index_messages.inbox' => 'The id of the inbox.',

    // ----------[ Message Resource ]----------

    'message_resource.action_notice' => 'Message :number sent.',

    // ----------[ Scripting ]----------

    'scripting.create_message_input.body' => 'The text of the message.',
    'scripting.create_message_input.inbox_id' => 'The chat to write in.',
    'scripting.create_message_requested_payload.body' => 'The text of the message about to be sent.',
    'scripting.create_message_requested_payload.inbox_id' => 'The id of the chat the message goes to.',
    'scripting.message_created_values.author_id' => 'Who wrote it.',
    'scripting.message_created_values.body' => 'Its text.',
    'scripting.message_created_values.inbox_id' => 'The chat it was written in.',
    'scripting.message_created_values.message_id' => 'The message itself.',
    'scripting.message_created_values.number' => 'Its place in the chat, from 1.',
    'scripting.message_read_values.inbox_id' => 'The chat it stands in.',
    'scripting.message_read_values.message_id' => 'The message itself.',
    'scripting.message_read_values.number' => 'Its place in the chat, from 1.',
    'scripting.message_read_values.reader_id' => 'Who read it.',
    'scripting.read_message_input.message_id' => 'The message to mark read.',

    // ----------[ Title ]----------

    'title' => 'Inboxes',

    // ----------[ Mark ]----------

    'mark.request' => 'Message request',
];
