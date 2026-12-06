# Plain English

Before you name a class, method, variable, file or column, or write a message, comment or commit message, choose ordinary English words and the terms programmers already use.

## Shape of a name

- Name a class, interface or enum with a short noun or noun phrase for what it is or the role it plays, such as `MessageSender`. A trait or an attribute may be a verb phrase, such as `HasComments`.
- Name a value for what it holds, such as `deadline` or `openTasks`.
- Start an action with its verb, such as `close` or `send`.
- Make a yes or no read as a question, such as `isOpen` or `hasTests`.
- Name a method that returns something for what it returns: `validate()` returns the validated values.

## Choosing a name

Check these questions in order and stop at the first yes.

1. Does the codebase already name this thing? Search for it and use that word with the same spelling everywhere.
2. Does the codebase have a settled word for something that does the same job? Reuse its noun and its method name.
3. Is there a common programming term for it, such as `Pipeline`, `Middleware`, `Scope`, `Lock`, `Cache` or `Queue`? Use it.
4. Does one ordinary noun say what it is, or one ordinary verb say what it does? Use it.
5. Otherwise, write one plain sentence saying what the thing is and build the name from its nouns and verbs.

## Before you write it

- Search for the word. If it already means something else in this codebase, pick another word.
- Read the call aloud as a sentence. If a reader new to the code cannot tell what it does and what comes back, choose again.
- Never invent a word or use a picture, such as `fence` or `whisper`, where a plain description works.
- Rename existing code only when the task asks for it.

## Two words for one thing

When the codebase uses two words for one thing, or one word for two things, use the word the surrounding code uses and tell the user where the conflict is.

## Messages and comments

Write error messages, log lines, comments and commit messages as short plain sentences with the words the codebase already uses. Say what happened and what to do: `Task 12 has no deadline. Set one before closing it.`
