@php
/** @var \Laravel\Boost\Install\GuidelineAssist $assist */
@endphp
# Laravel Pint Code Formatter

- Format the changed PHP files with `{{ $assist->binCommand('pint') }} --dirty --format agent`: at the end of a plan phase, or before a commit outside a plan; never between the tasks of a phase.
- Do not run `{{ $assist->binCommand('pint') }} --test --format agent`; run `{{ $assist->binCommand('pint') }} --format agent` to fix any formatting issues.
