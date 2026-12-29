<?php

declare(strict_types=1);

return [
    'asked' => ":name asks the user question :number: :title\n\n:context\n\nDo you know the answer? Then answer it for the user with questions_answer. Is it really for the user to decide? Leave it to them. Question id: :question",
    'answered_line' => 'Question :number, :title, was answered by :name: :answer',
    'withdrawn_line' => 'Question :number, :title, was withdrawn: there is nothing to answer.',
    'deleted_line' => 'Question :number, :title, was deleted: there is nothing to answer.',
    'choices' => "\n\nChoices:\n:choices",
    'answer_of' => ':name answered question :number: :answer',
    'message_of' => 'My answer to question :number: :answer',
];
