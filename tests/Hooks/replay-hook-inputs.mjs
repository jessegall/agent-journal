import { spawn } from "node:child_process";
import {
    appendFileSync, chmodSync, copyFileSync, cpSync, mkdirSync, mkdtempSync, readFileSync, readdirSync,
    realpathSync, rmSync, writeFileSync,
} from "node:fs";
import { createServer } from "node:http";
import { tmpdir } from "node:os";
import { join } from "node:path";
import { fileURLToPath } from "node:url";
import { compareHookReplays } from "./compare-hook-replays.mjs";
import { readStrace, startEslogger, withStrace } from "./trace-hook-programs.mjs";

const source = fileURLToPath(new URL("../../", import.meta.url));
const recordings = join(source, "tests/Recordings");
const clock = 1798395400;
const silent = '{"exitCode":0}';
const held = '{"exitCode":2,"held":true,"stderr":"Fixture refusal"}';
const skipped = new Set(["Interrupt", "PermissionRequest"]);
const factFields = {
    shownMessages: "journal_shown_messages",
    texts: "journal_texts",
    ends: "journal_background_ends",
    outputs: "journal_background_outputs",
    refusals: "journal_refused_calls",
    scheduledPrompts: "journal_scheduled_prompts",
    failures: "journal_tool_failures",
};

/** Loads every hook, retaining run boundaries and the original ordinal among other recorded events. */
function recordedRuns() {
    const runs = [];
    for (const file of readdirSync(join(recordings, "Hooks")).filter((name) => name.endsWith(".json"))) {
        const data = JSON.parse(readFileSync(join(recordings, "Hooks", file), "utf8"));
        const provider = data.provider ?? file.split("-")[0];
        if (!["claude", "codex"].includes(provider)) throw new Error(`Unknown provider in ${file}`);

        if (data.payloads) {
            const entries = Object.values(data.payloads).map((hook) => ({ hook }));
            runs.push({ provider, name: file, entries, recorded: true });
        }
        for (const [name, entries] of Object.entries(data.runs ?? {})) {
            runs.push({ provider, name: `${file}/${name}`, entries, recorded: true });
        }
        if (data.hooks) {
            const entries = data.hooks.map(({ event, payload }) => ({ hook: { ...payload, hook_event_name: event } }));
            runs.push({ provider, name: file, entries, recorded: true });
        }
    }

    return runs;
}

/** Supplies cases that exercise growing files, a failure, a skip, a retry, and a detached file report. */
function fixtureRuns() {
    const session = { session_id: "fixture", cwd: "/redacted", transcript_path: "/redacted/transcript.jsonl" };
    const tool = { ...session, tool_name: "Bash", tool_use_id: "fixture-call", tool_input: { command: "true" } };
    const event = (hook_event_name, hook, options = {}) => ({ hook: { hook_event_name, ...hook }, ...options });
    const rollout = readFileSync(join(recordings, "Drivers/codex-failed-patch-rollout.jsonl"), "utf8");
    const lines = rollout.trimEnd().split("\n");

    return [{
        provider: "codex",
        name: "fixture/edit and rollout",
        entries: [
            event("SessionStart", session),
            event("PreToolUse", tool, { follows: true }),
            event("PostToolUse", tool, { edited: true, transcript: lines.slice(0, 2).join("\n") + "\n" }),
            event("PostToolUseFailure", { ...tool, tool_use_id: "failed-call" }, {
                argument: "PostToolUse", transcript: lines.slice(2).join("\n") + "\n",
            }),
            event("Stop", session),
            event("Interrupt", session),
        ],
    }, {
        provider: "claude",
        name: "fixture/transcript and retry",
        entries: [
            event("SessionStart", session),
            event("PreToolUse", tool),
            event("PostToolUse", tool, { transcript: transcriptText(), retry: true }),
            event("PostCompact", session),
            event("MessageDisplay", { ...session, message_id: "fixture-text", index: 0, delta: "Done." }),
        ],
    }];
}

/** Supplies a transcript line whose age is computed by the provider's reader. */
function transcriptText() {
    const scheduled = {
        type: "user", turnOrigin: "scheduled", promptId: "fixture-prompt", message: { content: "Go." },
    };
    const shown = {
        type: "attachment",
        attachment: {
            type: "hook_additional_context",
            content: ["[inbox=00000000000000000000000001, message=00000000000000000000000002]"],
        },
    };
    const line = {
        type: "assistant", uuid: "fixture-text", timestamp: "2026-12-26T18:16:19.125Z",
        message: { id: "fixture-answer", content: [{ type: "text", text: "Done." }] },
    };

    return [scheduled, shown, line].map((row) => JSON.stringify(row) + "\n").join("");
}

/** Captures the bytes of each request before the comparison or the reply inspects them. */
async function receiver() {
    let active;
    const server = createServer(async (request, response) => {
        const chunks = [];
        for await (const chunk of request) chunks.push(chunk);

        const { requests, reply } = active;
        const route = request.url;
        const attempt = requests.filter((request) => request.route === route).length + 1;
        requests.push({ route, method: request.method, headers: request.headers, body: Buffer.concat(chunks) });
        const [status, body] = reply(route, attempt);
        response.writeHead(status, { "Content-Type": "application/json" });
        response.end(body);
    });
    await new Promise((resolve, reject) => {
        server.once("error", reject);
        server.listen(0, "127.0.0.1", resolve);
    });

    return {
        origin: `http://127.0.0.1:${server.address().port}`,
        use(requests, reply) { active = { requests, reply }; },
        close() { server.close(); },
    };
}

/** Resets the run at the same path and freezes transcript ages before they reach the hook. */
function prepareRun(folder, provider, origin) {
    rmSync(folder, { recursive: true, force: true });
    for (const name of ["display", "state", "home", "tmp", "bundle"]) {
        mkdirSync(join(folder, name), { recursive: true });
    }

    cpSync(join(source, "resources/terminal/lib"), join(folder, "bundle/lib"), { recursive: true });
    const hook = join(folder, "bundle/journal-hook");
    copyFileSync(join(source, "app/Drivers/resources/journal-hook.sh"), hook);
    chmodSync(hook, 0o700);
    const driver = provider === "codex" ? "Codex" : "Claude";
    const resources = join(source, "app/Drivers", driver, "resources");
    if (provider === "claude") cpSync(join(resources, "lib"), join(folder, "provider/lib"), { recursive: true });
    else mkdirSync(join(folder, "provider"));

    const reader = readFileSync(join(resources, "context-usage.jq"), "utf8");
    writeFileSync(join(folder, "provider/context-usage.jq"), `def now: ${clock};\n${reader}`);
    const fileReport = join(source, "app/Drivers/resources/journal-file-report.sh");
    copyFileSync(fileReport, join(folder, "bundle/journal-file-report.sh"));
    writeFileSync(join(folder, "origin"), origin + "\n");
    writeFileSync(join(folder, "transcript.jsonl"), "");
    writeFileSync(join(folder, "notes.txt"), "before\n");
    writeFileSync(join(folder, "package.json"), '{"scripts":{"test":"true"}}\n');
}

/** Captures state contents, including transcript offsets, display marks, and any pending file reports. */
function snapshot(folder) {
    return Object.fromEntries(readdirSync(folder, { withFileTypes: true })
        .sort((left, right) => left.name.localeCompare(right.name))
        .map((entry) => {
            const path = join(folder, entry.name);
            const contents = entry.isDirectory() ? snapshot(path) : readFileSync(path).toString("base64");

            return [entry.name, contents];
        }));
}

/** Drives the real shell with isolated paths and waits for inherited descriptors and traced descendants to close. */
async function runHook(command, input, env, cwd, tracing) {
    const [program, ...args] = tracing.mode === "strace" ? withStrace(join(cwd, "trace"), command) : command;
    const child = spawn(program, args, {
        cwd, env, detached: true,
        stdio: ["pipe", "pipe", "pipe", "ignore", "ignore", "ignore", "ignore", "ignore", "ignore", "pipe"],
    });
    const counted = tracing.logger?.follow(child.pid);
    const streams = [[], []];
    child.stdout.on("data", (chunk) => streams[0].push(chunk));
    child.stderr.on("data", (chunk) => streams[1].push(chunk));
    child.stdio[9].resume();
    child.stdin.on("error", () => {});
    child.stdin.end(input);

    const code = await new Promise((resolve, reject) => {
        const timer = setTimeout(() => {
            process.kill(-child.pid, "SIGKILL");
            reject(new Error("The hook or its descendants did not finish"));
        }, 15000);
        child.once("error", (error) => { clearTimeout(timer); reject(error); });
        child.once("close", (code, signal) => {
            clearTimeout(timer);
            if (signal) reject(new Error(`The hook ended with ${signal}`));
            else resolve(code);
        });
    });
    const programs = counted ? await counted() : tracing.mode === "strace" ? readStrace(cwd, "trace") : undefined;

    return { result: [code, ...streams.map((chunks) => Buffer.concat(chunks))], programs };
}

/** Supplies the replies and side effects of one input without running any recorded command. */
async function playInput(run, entry, ordinal, folder, server, tracing, extra) {
    const event = entry.hook.hook_event_name;
    const id = `${run.name} input ${ordinal + 1}`;
    const refuses = run.name.endsWith("/refused launch") && event === "PreToolUse";
    const group = refuses ? "RefusedPreToolUse" : event;
    const requests = [];
    server.use(requests, (route, attempt) => {
        if (![`/hooks/${run.provider}`, "/file-edits", "/run-texts"].includes(route)) return [404, "{}"];
        if (route === "/hooks/" + run.provider) {
            if (refuses) return [200, held];
            if (entry.retry && attempt === 1) return [422, "{}"];
            if (entry.follows) return [200, JSON.stringify({ exitCode: 0, follows: [join(folder, "notes.txt")] })];
        }

        return [200, silent];
    });
    if (entry.transcript) appendFileSync(join(folder, "transcript.jsonl"), entry.transcript);
    if (entry.edited) writeFileSync(join(folder, "notes.txt"), "after\n");

    const env = {
        PATH: process.env.PATH, LC_ALL: "C", TZ: "UTC", HOME: join(folder, "home"), TMPDIR: join(folder, "tmp"),
        JOURNAL_BUNDLE: join(folder, "bundle"), JOURNAL_TOKEN: "replay-dummy",
        JOURNAL_ORIGIN_FILE: join(folder, "origin"), JOURNAL_START_SECONDS: "0", JOURNAL_HOOK_SECONDS: "4",
        JOURNAL_PROJECT_ROOT: folder, JOURNAL_CONTEXT_FOLDER: join(folder, "state"),
        JOURNAL_DISPLAY_FOLDER: join(folder, "display"), JOURNAL_SERVER_FOLDER: join(folder, "state"),
        JOURNAL_SESSION_FILE: join(folder, "state/session"),
        JOURNAL_CONTEXT_USAGE_READER: join(folder, "provider/context-usage.jq"),
    };
    const script = join(folder, "bundle/journal-hook");
    const shell = extra ? '/usr/bin/true; exec "$@"' : 'exec "$@"';
    const command = ["/bin/sh", "-c", shell, "driver-hook", script, run.provider, entry.argument ?? event];
    const hook = { ...entry.hook };
    if (hook.cwd === "/redacted") hook.cwd = folder;
    if (hook.transcript_path === "/redacted/transcript.jsonl") hook.transcript_path = join(folder, "transcript.jsonl");
    const { result, programs } = await runHook(command, entry.raw ?? JSON.stringify(hook) + "\n", env, folder, tracing);
    const state = {
        display: snapshot(join(folder, "display")),
        run: snapshot(join(folder, "state")),
        home: snapshot(join(folder, "home")),
    };

    return { id, provider: run.provider, group, result, requests, programs, state, recorded: run.recorded };
}

/** Plays each trace window for one hook before advancing the input or resetting the run. */
async function replay(runs, folder, server, tracing, extra = false) {
    const inputs = [];
    for (const run of runs) {
        prepareRun(folder, run.provider, server.origin);
        for (const [ordinal, entry] of run.entries.entries()) {
            if (!entry.hook) continue;

            inputs.push(await playInput(run, entry, ordinal, folder, server, tracing, extra && inputs.length === 0));
        }
    }

    return inputs;
}

/** Reports how many hooks, requests, skips and launches each provider and moment used. */
function countsOf(inputs) {
    const counts = {};
    for (const { provider, group, requests, programs } of inputs) {
        const row = counts[`${provider}/${group}`] ??= {
            inputs: 0, requests: 0, skips: 0, forks: 0, execs: 0, fileReportForks: 0, fileReportExecs: 0,
        };
        row.inputs++;
        row.requests += requests.length;
        row.skips += Number(requests.length === 0);
        for (const key of ["forks", "execs", "fileReportForks", "fileReportExecs"]) row[key] += programs?.[key] ?? 0;
    }

    return counts;
}

/** Counts facts in the captured requests after their bytes have been judged. */
function factCounts(inputs) {
    const totals = { ...Object.fromEntries(Object.keys(factFields).map((fact) => [fact, 0])), edits: 0 };
    for (const { requests } of inputs) {
        for (const { body, route } of requests) {
            const value = JSON.parse(body);
            for (const [count, field] of Object.entries(factFields)) {
                totals[count] += Object.keys(value[field] ?? {}).length;
            }
            if (route === "/run-texts") totals.texts++;
            if (route === "/file-edits") totals.edits += value.files.length;
        }
    }

    return totals;
}

/** Verifies that each deliberate request fault reaches the expected part of the comparator. */
function requestFaults(inputs) {
    const index = inputs.findIndex((input) => input.requests.length > 0);
    if (index === -1) return { dropped: [], doubled: [], broken: [], changed: [] };

    const first = inputs[index];
    const [request, ...others] = first.requests;
    const faults = {
        dropped: [others, ["missing request"]],
        doubled: [[request, request, ...others], ["extra request"]],
        broken: [[{ ...request, body: Buffer.from("{\n") }, ...others], ["broken replay body"]],
        changed: [[{ ...request, body: Buffer.from('{"changed":true}\n') }, ...others], [
            "different bytes", "different JSON",
        ]],
    };

    return Object.fromEntries(Object.entries(faults).map(([name, [requests, expected]]) => {
        const replay = inputs.with(index, { ...first, requests });
        const failures = compareHookReplays(inputs, replay);

        return [name, expected.filter((prefix) => failures.some((failure) => failure.startsWith(prefix)))];
    }));
}

/** Checks the observed behavior including refusals and requests that must survive a detached send. */
function checkOutcomes(inputs, sample) {
    const failures = [];
    for (const input of inputs) {
        const shouldSkip = skipped.has(input.group);
        const code = input.group === "RefusedPreToolUse" ? 2 : 0;
        if (input.result[0] !== code || shouldSkip !== (input.requests.length === 0)) {
            failures.push(`unexpected exit or request count: ${input.id}`);
        }
    }
    const edited = inputs.find((input) => input.id === "fixture/edit and rollout input 3");
    if (!edited.requests.some((request) => request.route === "/file-edits")) {
        failures.push("detached edit was not sent");
    }
    if (!sample) {
        const retried = inputs.find((input) => input.id === "fixture/transcript and retry input 3");
        if (retried.requests.filter((request) => request.route === "/hooks/claude").length !== 2) {
            failures.push("retry without added facts was not sent");
        }
    }

    return failures;
}

/** Compares two isolated plays with each jq and emits counts and findings without recording their contents. */
export async function replayHookInputs(args) {
    const mode = args[0] ?? "untraced";
    const sample = args[1] === "sample";
    if (!["untraced", "strace", "eslogger"].includes(mode)) throw new Error(`Unknown trace mode: ${mode}`);

    const folder = realpathSync(mkdtempSync(join(tmpdir(), "journal-hook-replay-")));
    const server = await receiver();
    let logger;
    try {
        if (mode === "eslogger") logger = await startEslogger();
        const tracing = { mode, logger };
        const recorded = recordedRuns();
        const fixtures = fixtureRuns();
        const [first] = recorded;
        const [edit] = fixtures;
        // PHPUnit runs a small end-to-end check within its normal limit; the command defaults to the whole corpus.
        const runs = sample
            ? [{ ...first, entries: first.entries.slice(0, 1) }, { ...edit, entries: edit.entries.slice(0, 3) }]
            : [...recorded, ...fixtures];
        const work = join(folder, "run");
        const before = await replay(runs, work, server, tracing);
        const after = await replay(runs, work, server, tracing);
        const failures = [...compareHookReplays(before, after), ...checkOutcomes(before, sample)];
        const faults = requestFaults(after);
        if (faults.dropped.length !== 1 || faults.doubled.length !== 1
            || faults.broken.length !== 1 || faults.changed.length !== 2) {
            failures.push("a deliberate request fault passed");
        }

        if (mode !== "untraced") {
            const [run] = runs;
            const [input] = await replay([{ ...run, entries: run.entries.slice(0, 1) }], work, server, tracing, true);
            faults.extraProgram = compareHookReplays(before.slice(0, 1), [input]);
            const gained = input.programs.execs - before[0].programs.execs;
            if (gained !== 1 || faults.extraProgram.length !== 1
                || !faults.extraProgram[0].startsWith("different launches:")) {
                failures.push("the deliberate extra program did not fail on launches alone");
            }
        }

        const malformed = {
            provider: "codex", name: "fixture/malformed input",
            entries: [{ hook: { hook_event_name: "PreToolUse" }, raw: "{" }],
        };
        const [raw] = await replay([malformed], work, server, tracing);
        if (raw.requests.length !== 1 || raw.requests[0].body.toString() !== "{\n") {
            failures.push("malformed input was not relayed raw");
        }

        const report = {
            mode, recorded: before.filter((input) => input.recorded).length, baseline: countsOf(before),
            replay: countsOf(after), faults, failures,
        };
        if (failures.length === 0) {
            report.facts = factCounts(before);
            report.replayedFacts = factCounts(after);
        }
        console.log(JSON.stringify(report));
        process.exitCode = Number(failures.length > 0);
    } finally {
        logger?.stop();
        server.close();
        rmSync(folder, { recursive: true, force: true });
    }
}
