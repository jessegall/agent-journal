#!/usr/bin/env node
// Stands in for Claude Code and Codex in the container of an agent, and does what a recorded agent did there, for real: it
// speaks the protocol of the driver it is called as, sends each hook through the container's own script, calls the tools
// of the journal, runs the commands and writes the files. Only the thinking of the model is left out.
import { spawn } from "node:child_process";
import { randomUUID } from "node:crypto";
import { appendFileSync, existsSync, mkdirSync, readFileSync, writeFileSync } from "node:fs";
import { basename, dirname } from "node:path";
import { createInterface } from "node:readline";

const DRIVER = basename(process.argv[1]).startsWith("codex") ? "codex" : "claude";
const RECORDINGS = "/played";
const TOOLS = "http://journal:54700/agent/mcp/v1";
const JOURNAL_TOOL = "mcp__journal__";
const PROTOCOL = "2026-07-28";
// The longest a command of an agent may take, so one that waits for something outside never holds the play.
const COMMAND_SECONDS = 60;
// What the last answer of the real programs filled of their window.
const TOKENS = { used: 48000, window: 200000 };

// Stand-ins for every program of the image, which note their start in the file HOOK_PROGRAMS names.
const COUNTING = "/opt/played/counting";
const HOOK = "/usr/local/bin/journal-hook";
// How many hooks were sent, by their event.
const sentHooks = new Map();

let sessionId = argumentAfter("--session-id") ?? argumentAfter("--resume") ?? randomUUID();
let lastRequest = 0;

const say = (line) => process.stdout.write(`${JSON.stringify(line)}\n`);

/** The words behind an option of the command line. */
function argumentAfter(option) {
    const place = process.argv.indexOf(option);

    return place < 0 ? undefined : process.argv[place + 1];
}

/** The recorded agent the prompt names, with the folders of its time replaced by those of this container. */
function recordingIn(prompt) {
    const [, actor] = /\[recorded:([0-9a-z]{26})\]/.exec(prompt) ?? [];
    const file = `${RECORDINGS}/${actor}.json`;

    if (actor === undefined || !existsSync(file)) return { hooks: [], words: [] };

    const text = readFileSync(file, "utf8");
    const folder = JSON.parse(text).hooks.find(({ payload }) => payload.cwd)?.payload.cwd;

    return JSON.parse(folder ? text.replaceAll(folder, process.cwd()) : text);
}

/** Runs a program with the text as its input, and gives what it printed and its exit code. */
function run(command, args, input = "", seconds = COMMAND_SECONDS, env = process.env) {
    return new Promise((resolve) => {
        const child = spawn(command, args, { env, stdio: ["pipe", "pipe", "pipe"] });
        const timer = setTimeout(() => child.kill("SIGKILL"), seconds * 1000);
        let stdout = "";
        let stderr = "";

        child.stdout.on("data", (part) => (stdout += part));
        child.stderr.on("data", (part) => (stderr += part));
        child.on("error", (error) => resolve({ code: 127, stdout, stderr: String(error) }));

        child.on("close", (code) => {
            clearTimeout(timer);
            resolve({ code: code ?? 137, stdout, stderr });
        });

        // A program that reads nothing closes its input early.
        child.stdin.on("error", () => {});
        child.stdin.end(input);
    });
}

/** Sends a hook the way the driver does, through the script of the container, and gives its answer. */
async function sendHook(event, payload) {
    const sent = { ...payload, session_id: sessionId, cwd: process.cwd(), hook_event_name: event };
    const env = { ...process.env, PATH: `${COUNTING}:${process.env.PATH}`, HOOK_PROGRAMS: programsOf(event) };
    const { code, stdout, stderr } = await run(HOOK, [DRIVER, event], JSON.stringify(sent), 600, env);
    sentHooks.set(event, (sentHooks.get(event) ?? 0) + 1);
    note(`${event} ${payload.tool_name ?? ""} ${code} ${stderr.slice(0, 200)}`);
    // The journal counts it, as the play fails on a hook that fails in a container.
    if (code !== 0) await fetch(new URL(`/played/hook-failed/${event}`, TOOLS)).catch(() => {});

    try {
        return JSON.parse(stdout).hookSpecificOutput ?? {};
    } catch {
        return {};
    }
}

/** The file in which the programs of the hooks of an event stand, one on each line. */
function programsOf(event) {
    return `/tmp/played-programs-${process.pid}-${event}`;
}

/** Tells the journal that counts how many programs the hooks of this turn started. */
async function tellPrograms() {
    for (const [event, hooks] of sentHooks) {
        const file = programsOf(event);
        const programs = existsSync(file) ? readFileSync(file, "utf8").split("\n").length - 1 : 0;

        await fetch(new URL(`/played/hook-programs/${event}/${hooks}/${programs}`, TOOLS)).catch(() => {});
        writeFileSync(file, "");
    }

    sentHooks.clear();
}

/** Sends a request to the tools of the journal, as both drivers do, and gives its answer as text. */
async function ask(method, params = {}) {
    const clientInfo = { name: "claude-code", version: "2.1.358" };

    const _meta = {
        "io.modelcontextprotocol/protocolVersion": PROTOCOL,
        "io.modelcontextprotocol/clientInfo": clientInfo,
        "io.modelcontextprotocol/clientCapabilities": {},
    };

    const answer = await fetch(TOOLS, {
        method: "POST",
        headers: {
            Accept: "application/json, text/event-stream",
            Authorization: `Bearer ${process.env.JOURNAL_TOKEN}`,
            "Content-Type": "application/json",
            "Mcp-Method": method,
            "Mcp-Protocol-Version": PROTOCOL,
            ...(params.name ? { "Mcp-Name": params.name } : {}),
        },
        body: JSON.stringify({ jsonrpc: "2.0", id: ++lastRequest, method, params: { ...params, _meta } }),
    });

    note(`${method} ${params.name ?? ""} ${answer.status}`);

    return answer.text();
}

/** Does what the tool did, and gives what it answered. */
async function useTool(name, input, answer) {
    if (name.startsWith(JOURNAL_TOOL)) {
        return ask("tools/call", { name: name.slice(JOURNAL_TOOL.length), arguments: input });
    }

    if (name === "Bash") {
        const { code, stdout, stderr } = await run("sh", ["-c", input.command ?? "true"]);

        return typeof answer === "string" ? stdout + stderr : { ...answer, stdout, stderr, exit_code: code };
    }

    changeFile(name, input);

    return name === "apply_patch" ? (await run("apply_patch", [input.command ?? ""])).stdout : answer;
}

/** Reads or writes the file the tool names, as the driver does by itself. */
function changeFile(name, { file_path: file, content, old_string: before, new_string: after }) {
    if (file === undefined) return;

    try {
        if (name === "Write") {
            mkdirSync(dirname(file), { recursive: true });
            writeFileSync(file, content);
        }

        const text = readFileSync(file, "utf8");

        if (name === "Edit") writeFileSync(file, text.replace(before, () => after));
    } catch (error) {
        note(`${name} ${error.message}`);
    }
}

/** Plays all the recorded agent did, in its order: one turn holds every turn it had. */
async function play(prompt, speak) {
    const { hooks, words } = recordingIn(prompt);
    const given = new Map();
    const every = Math.max(1, Math.ceil(hooks.length / Math.max(1, words.length)));

    for (const [place, { event, payload }] of hooks.entries()) {
        if (place % every === 0 && words.length > 0) speak(words.shift());

        const id = payload.tool_use_id && `toolu_${sessionId.slice(0, 8)}${payload.tool_use_id.slice(-16)}`;
        const fields = { ...payload, ...(id ? { tool_use_id: id } : {}) };

        if (event === "PreToolUse") {
            const { updatedInput, permissionDecision } = await sendHook(event, fields);
            const after = hooks.slice(place + 1).find((hook) => hook.payload.tool_use_id === payload.tool_use_id);

            // A tool the journal refuses here is not used, as an agent would not either.
            if (permissionDecision !== "deny") {
                const input = updatedInput ?? payload.tool_input ?? {};
                given.set(id, await useTool(payload.tool_name, input, after?.payload.tool_response));
            }

            continue;
        }

        if (event === "PostToolUse") {
            if (given.has(id)) await sendHook(event, { ...fields, tool_response: given.get(id) });

            continue;
        }

        await sendHook(event, event === "UserPromptSubmit" && place < 2 ? { ...fields, prompt } : fields);
        if (event === "SessionStart") await ask("server/discover").then(() => ask("tools/list"));
    }

    words.forEach(speak);
    await tellPrograms();
}

/** What was done stands in the container, so a play that stops can be understood. */
function note(line) {
    appendFileSync("/tmp/played-driver.log", `${new Date().toISOString()} ${line}\n`);
}

/** Answers one line of the journal as Claude Code does in its stream of JSON. */
async function answerAsClaude(line) {
    if (line.type === "control_request") {
        const response = { subtype: "success", request_id: line.request_id, response: { commands: [] } };

        return say({ type: "control_response", response });
    }

    if (line.type !== "user") return;

    let last = "Done.";
    const usage = { input_tokens: TOKENS.used, output_tokens: 1 };
    say({ type: "system", subtype: "init", session_id: sessionId });

    await play(line.message.content, (text) => {
        last = text;
        const message = { role: "assistant", model: "played", content: [{ type: "text", text }], usage };
        say({ type: "assistant", session_id: sessionId, message });
    });

    const result = { type: "result", subtype: "success", is_error: false, result: last, session_id: sessionId };
    say({ ...result, usage, modelUsage: { played: { contextWindow: TOKENS.window } } });
}

/** Answers one line of the journal as the app server of Codex does. */
async function answerAsCodex({ id, method, params }) {
    if (method === "initialize") return say({ id, result: { userAgent: "played" } });

    if (method === "thread/start" || method === "thread/resume") {
        sessionId = params.threadId ?? randomUUID();

        return say({ id, result: { thread: { id: sessionId } } });
    }

    if (method !== "turn/start") return;

    const turn = randomUUID();
    const about = { threadId: sessionId, turnId: turn };
    say({ id, result: { turn: { id: turn, status: "inProgress" } } });

    await play(params.input.map(({ text }) => text).join("\n"), (text) => {
        const item = { type: "agentMessage", id: randomUUID() };
        say({ method: "item/started", params: { ...about, item: { ...item, text: "" } } });
        say({ method: "item/agentMessage/delta", params: { ...about, itemId: item.id, delta: text } });
        say({ method: "item/completed", params: { ...about, item: { ...item, text } } });
    });

    const last = { totalTokens: TOKENS.used };
    const tokenUsage = { total: last, last, modelContextWindow: TOKENS.window };
    say({ method: "thread/tokenUsage/updated", params: { ...about, tokenUsage } });
    say({ method: "turn/completed", params: { threadId: sessionId, turn: { id: turn, status: "completed" } } });
}

async function main() {
    // A program the journal asks for its version or its models is not at work.
    if (process.argv.includes("--version")) return console.log(DRIVER === "codex" ? "codex-cli 0.177.0" : "2.1.358");

    for await (const line of createInterface({ input: process.stdin })) {
        if (line.trim() === "") continue;
        await (DRIVER === "codex" ? answerAsCodex : answerAsClaude)(JSON.parse(line));
    }
}

if (process.argv[2] === "--replay-hooks") {
    const { replayHookInputs } = await import("./replay-hook-inputs.mjs");
    await replayHookInputs(process.argv.slice(3));
} else {
    await main();
}
