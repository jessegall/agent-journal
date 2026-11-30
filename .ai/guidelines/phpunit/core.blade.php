@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
@scoped(['tests/**', 'domain/*/tests/**'])
# PHPUnit

- This project uses PHPUnit. A test lives in the folder of its kind (`tests/Commands`, `tests/Routes`, `tests/Reads`, `tests/Machinery`, `tests/Unit`, `tests/Architecture`, and the same under `domain/*/tests`), names what it tests with its attribute, and works through the test journal; see "What a test is and how it asserts" and "Tests work through the test journal".
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.

## Running Tests

- Tests run in Docker only, through `composer test:run -- <files>` or `composer test:run -- --filter=<method> <file>`; never on the host.
- Run the narrowest set of tests that covers the change, and never the full suite to check a fix.
- After a failure, fix every failure on the list first, then rerun only the failed tests once; see "Rerunning and draining failed tests".
@endscoped
