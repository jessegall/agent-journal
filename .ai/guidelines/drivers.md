# Drivers declare what differs between them

- Both drivers run headless: Claude Code with `--print`, Codex with `exec`.
- No code asks which driver it runs on: no driver key, label, hook protocol or class is compared, matched or tested with instanceof outside that driver's own folder. What differs between drivers is declared by each driver (its adapter or capabilities) and asked of it. `DriverIdentityChecksTest` fails on such a check (rule 147, user message 43902).
