<?php

declare(strict_types=1);

return [
    'about' => 'It is about the words “:quote”.',
    'answer' => 'Answer it with comments_create and this comment as parentComment. Read the rest of the talk with comments_index.',
    'on_message' => 'It is on message :message of that chat. Read that message with messages_read.',
    'started_agent' => 'It is on work of your subagent :name, who does not hear of it. Do what it says yourself, or give it to them with messages_create.',
    'still_waiting' => 'Still waiting for you: :comments. Answer each with comments_create as its parentComment, or set isResolved with comments_update when nothing is left to do or say.',
    'written' => ':name wrote :comment on :record: “:text”.',
];
