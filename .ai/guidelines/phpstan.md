# PHPStan stays plain and fast

PHPStan checks types, and nothing else. The project's own rules live in the architecture validators and its fixes in
the refactoring tools, both PHP over the one parsed tree, so they stay fast.

- Write no PHPStan rule. A rule about the project's code is an `ArchitectureValidator` (see "Refactoring goes through
  the refactoring tools" and "What a test is and how it asserts").
- Write no PHPStan extension unless PHPStan cannot know a type without it and a doc comment cannot say it. An
  extension is a lookup: it answers from the node and the scope PHPStan hands it, reads no file, walks no tree,
  reflects nothing beyond what the scope gives, and keeps no state between calls.
- No tool, validator or test runs PHPStan, or any other program, to learn something about the code: the tree answers
  it, or the case is left for a person.
- Before an extension is added or kept, measure PHPStan's run with and without it on the whole project, and keep it
  only when the run without it reports real errors and the run with it is no slower to speak of.
