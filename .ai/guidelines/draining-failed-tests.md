# Rerunning and draining failed tests

- After a failure, rerun only what proves the fix: the failed test methods by name (`composer test:run -- --filter=<method> <file>`) and the files touched since. Never rerun `composer test:affected` or the full suite to check one fix.
- A run that stopped on Pint, PHPStan, types or a fatal error before its tests: rerun just that check.
- Fix the whole batch, then rerun once: fix every failure on the list in one go, and only then rerun the failed tests. Never fix a few and rerun, never rerun in small batches.
- A full run that fails is drained, never run again until every failure is fixed:
  1. Write every failed test of the run to one file, one test per line by its node id, read from the run's output.
  2. Group the lines by cause: the same error, the same changed code, the same missing fixture. Put the biggest group first.
  3. Fix the biggest groups first, one after another, with no test run in between: a cause shared by many tests is fixed once, at its source.
  4. Then run small bounded runs of only the failed tests, by name, a few groups at a time, and delete each line whose test passes.
  5. A test that fails for a new cause gets its own group.
- When the file is empty, the drain is done: every failed test passed again by name, and the files touched by its
  fixes passed through `composer test:affected`. No full run follows.
- A full run follows only when a fix changed something many tests share, such as the test journal, a base test class,
  a service provider, a middleware, a migration or a shared scan. Then one full run proves the whole, and a failure in
  it starts a new file.
