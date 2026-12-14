@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
@scoped(['tests/**', 'domain/*/tests/**'])
# PHPUnit

- This project uses PHPUnit. A domain's tests live in its own `tests` folder, those of the engine and the app under
  `tests`; each names what it proves with its attribute. See "What a test is and how it asserts" and "Tests work through
  the engine's test case".
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Tests run in Docker only, through `composer test:run -- <files>` or `composer test:run -- --filter=<method> <file>`; never on the host.
- Run the narrowest set of tests that covers the change, and never the full suite to check a fix.
- After a failure, fix every failure on the list first, then rerun only the failed tests once; see "Rerunning and draining failed tests".
@endscoped
