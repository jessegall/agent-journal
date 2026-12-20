# Names

Plain English everywhere: ordinary words and the usual terms of programming. Never an invented, rare or poetic word. Load the
`plain-english` skill before you write or change a name.

## Finding a name

Answer in order and stop at the first yes.

1. Does the codebase already name this thing? Use that word.
2. Does it have a settled word for something with the same job? Use its noun and its method.
3. Is there a common programming term? Use it.
4. Does one ordinary noun say what it is, or one verb what it does? Use it.
5. Otherwise write one plain sentence that says what it is, and make the name of its nouns and verbs.

Then check that the word means nothing else here, and read the call aloud.

## Shapes

- A class is a short noun for what it is or the role it plays, and one that does work ends in that role: `PageResolver`, `TaskReader`.
  Never a verb phrase, a clause or the things it handles. A trait or an attribute may be a verb phrase: `HasComments`.
- A value says what it holds, never what will be done with it. An action starts with its verb. An event says what happened. A yes
  or no reads as a question. An id says id: `actorId`, `memberIds`.
- A contract is named for what it offers, never for how its class does it.
- A scope and a read are named for what they select by: `forActor`, `forRecord`.
- A local handed to a call has the name of the parameter it fills.
- `Utils` is only a folder, for calculations several owners share. What draws in a list is an item, never a row.
- Claude Code, Codex and whatever else runs an agent is a driver, never a program.

`NameGrammarValidator` checks every name. A word we do not want goes into `tools/refactoring/naming/forbidden-words.txt`.
