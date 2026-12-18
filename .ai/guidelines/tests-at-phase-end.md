# Tests at the end of a plan phase

- A worker follows this file too: it runs no test between tasks, and before each commit runs `composer test:affected` once (the architecture tests on its changed files included), then Pint, PHPStan and the type check on its changes, and fixes every failure before it commits. It never runs the full suite. The main agent reruns the affected tests at the merge.
- Work a plan phase by phase. Inside a phase, write every task back to back and run nothing between tasks: no tests, no checks, no code formatters (Pint) and no linters or static analysis (PHPStan, the commandments judge, type checks), not even for one file.
- At the end of each phase, once: `composer test:affected` (only the tests the changed files can break, found ring by ring from the changed code), then Pint, PHPStan and the judge (`journal commandments-judge-changes`). Fix what they find and rerun only what failed.
- The full suite, `composer test`, runs only when the owner asks for it: never at a phase's end, at a plan's end or in a loop.
- Commit after each phase, then go straight on to the next phase without stopping to report.
