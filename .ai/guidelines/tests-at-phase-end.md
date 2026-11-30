# Tests at the end of a plan phase

- A worker runs no tests or checks at all: no test of any kind, no Pint, PHPStan, vue-tsc, judge, names or texts check, not at a phase end and not after a fix. It writes its whole unit, proves each point with file:line, and asks for the merge once at the end. The main agent runs every check below at the merge and sends back what fails. The rest of this file is for the main agent.
- Work a plan phase by phase. Inside a phase, write every task back to back and run nothing between tasks: no tests, no checks, no code formatters (Pint) and no linters or static analysis (PHPStan, the commandments judge, type checks), not even for one file.
- At the end of each phase, once: `composer test:affected` (only the tests the changed files can break, read from the domain boundaries), then Pint, PHPStan and the judge (`journal commandments-judge-changes`). Fix what they find and rerun only what failed.
- At the end of the whole plan, once: the full suite, `composer test`. Never the full suite between phases, never in a loop.
- Commit after each phase, then go straight on to the next phase without stopping to report.
