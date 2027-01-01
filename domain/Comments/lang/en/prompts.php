<?php

declare(strict_types=1);

return [
    'more' => ':count more comments. Read them with comments_index.',
    'about' => 'It is about the words “:quote”.',
    'answer' => 'Answer with comments_create, this comment as parentComment. The rest of the talk: comments_index.',
    'on_message' => 'It is on message :message of that chat: read it with messages_read.',
    'started_agent' => 'It is on work of your subagent :name, who does not hear of it: do what it says yourself, or pass it on with messages_create.',
    'still_waiting' => 'Still waiting for you: :comments. Answer each with comments_create as its parentComment, or set isResolved with comments_update when nothing is left to do or say.',
    'written' => ':name wrote :comment on :record: “:text”.',
];
