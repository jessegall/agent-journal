# Names are checked by a scan, never approved by list

- No name is written down as approved. `php tools/refactoring/name-faults.php` reads every name of the project through ScanCache (PHP, frontend, shell scripts, file names) and refuses each that breaks the grammar of `tools/refactoring/name-grammar.php` or holds a word of `tools/refactoring/naming/forbidden-words.txt`. The names check and `NamesFollowTheRulesTest` run it. Run it at every phase end, every plan end, and whenever the user asks.
- `php tools/refactoring/name-words.php --since=<commit>` lists the words that are new since a commit, and without `--since` every word with its count, so a word that slipped through is found. A word we do not want goes into `forbidden-words.txt`; a verb with a better word goes in as `verb:<word>`; a bad shape goes into the grammar.
- A name says what a thing is, never what will be done with it (`PendingStep`, not `StepToRun`); an action starts with its verb; an event says what happened; a yes or no reads as a question; an action that tells someone notifies.
- Rename with `php tools/refactoring/rename.php --map=<word>:<new word>,... [--type=] [--namespace=] [--path=] [--verb]`, every rename of the work in one map, read the list it prints, then add `--apply`: it renames PHP, TypeScript and Vue names from each language's syntax tree, never by search and replace. Shell names are renamed by hand.

- Name stored records for what they represent, such as Account or AccountResource. Name values drawn in lists as items, such as AccountListItemData. The names check refuses `row` and `rows`.
