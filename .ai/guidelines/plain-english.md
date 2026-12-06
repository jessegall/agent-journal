# Plain English in code

Write all code in plain English: name every class, method, variable, file and message with ordinary words and the terms commonly used in programming. Never invent words, use rare or poetic words, or coin your own jargon.

Class, interface, enum and trait names are short names, never sentences with a clause in them: a noun or noun phrase for what the type is or the role it plays (`StackTarget`, `PageProvider`, `MessageSender`), never a verb phrase about what its implementer does (`ProvidesPages`) and never a name like `ChangesWhatUsersSee`. Traits and attributes keep verb names (`HasComments`).

## The ladder for a name

Before you write a name for a class, method, variable, file or column, check these questions in order and stop at the first yes.

1. **Does the codebase already name this thing?** Search for it (`grep`, `php tools/refactoring/name-words.php`). Use that word and its spelling everywhere: a task is a `task`, never a `job` in one file and a `workItem` in the next.
2. **Does the codebase already have a settled word for something that does the same job?** Use that word. A class that makes things is a `Factory` with `make()`, one that refuses bad input is a `Validator` with `validate()`, one that keeps things by name is a `Registry`, one that reads a model's records is a `Resolver` with `resolve()`.
3. **Does the word you want already mean something else here?** Then it is taken: choose another. A `target` is the record a command acts on, a `process` is a watched shell command, a `sequence` is a list of steps an agent follows. One word never means two things.
4. **Is there a common programming term for what it is or does?** Use it: `Pipeline`, `Middleware`, `Scope`, `Lock`, `Cache`, `Queue`, `Listener`.
5. **Does one ordinary noun say what it is, or one ordinary verb say what it does?** Use it. A value is named for what it holds (`deadline`, `openTasks`), an action starts with its verb (`close`, `send`), a yes or no reads as a question (`isOpen`, `hasTests`), and a method that gives something back is named for what it gives (`validate()` returns the validated values; `checked()` says nothing).
6. **Otherwise** you are about to invent a word or a picture (`fence`, `catalogue`, `whisper`). Stop: say in one plain sentence what the thing is, take its name from the nouns and verbs of that sentence, and run `php tools/refactoring/name-faults.php` on it before you write it into a file.

Then read the call aloud as a sentence, `$scopes = ScopeValidator::validate($target, $declared)`. When a reader new to the code cannot say what comes back, the name is wrong.
