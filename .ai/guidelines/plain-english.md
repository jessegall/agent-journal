# Plain English in code

Write all code in plain English: name every class, method, variable, file and message with ordinary words and the terms commonly used in programming. Never invent words, use rare or poetic words, or coin your own jargon.

Class, interface, enum and trait names are short names, never sentences with a clause in them: a noun or noun phrase for what the type is or the role it plays (`PageResolver`, `MessageSender`, `DomainRegistry`), never a verb phrase about what its implementer does (`ProvidesPages`) and never a name like `ChangesWhatUsersSee`. Traits and attributes keep verb names (`HasComments`).

A contract is named for what it offers whoever uses it, never for how its class does it: `ShellSegmentReader` reads the
segments, and that `ShellSegmentCache` keeps them in a cache is the class's own business. A contract and its only
class share a word of their names, never need the same one (`SingleImplementationValidator`).

## The ladder for a name

Load the `plain-english` skill (`.claude/skills/plain-english/SKILL.md`) before you write or rename a name: it holds the shape of each kind of name, the ladder and the checks before you write. In short, for every new name answer these in order and stop at the first yes:

1. Does the codebase already name this thing? Use that word.
2. Does the codebase have a settled word for something that does the same job? Reuse its noun and method name (`Validator` with `validate()`).
3. Is there a common programming term for it? Use it (`Pipeline`, `Middleware`, `Scope`, `Lock`).
4. Does one ordinary noun say what it is, or one ordinary verb what it does? Use it.
5. None of the above: write one plain sentence saying what the thing is, build the name from its nouns and verbs, and run `NameGrammarValidator` on it (see "Names are checked by a scan, never approved by list").

Then check the word is free (one word, one meaning) and read the call aloud: when a reader new to the code cannot tell what it does and what comes back, the name is wrong. When the codebase disagrees with itself, use the word the surrounding code uses and tell the user where the conflict is.
