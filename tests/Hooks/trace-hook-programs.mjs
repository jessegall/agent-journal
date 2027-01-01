import { spawn } from "node:child_process";
import { readdirSync, readFileSync, rmSync } from "node:fs";
import { basename } from "node:path";
import { createInterface } from "node:readline";

/** Counts successful execs and forks, including the subtree that sends a detached file report. */
function countPrograms(processes) {
    const reportRoots = new Set([...processes].filter(([, process]) => process.report).map(([pid]) => pid));
    const counts = { forks: 0, execs: 0, fileReportForks: 0, fileReportExecs: 0, names: {} };

    for (const [pid, process] of processes) {
        let parent = process.parent;
        while (parent && !reportRoots.has(parent)) parent = processes.get(parent)?.parent;
        const reports = reportRoots.has(pid) || reportRoots.has(parent);
        counts.forks += Number(process.parent !== undefined);
        counts.fileReportForks += Number(reports && process.parent !== undefined);
        counts.execs += process.programs.length;
        if (reports) counts.fileReportExecs += process.programs.length;

        for (const name of process.programs) counts.names[name] = (counts.names[name] ?? 0) + 1;
    }

    if (counts.execs === 0) throw new Error("The tracer recorded no program launch");

    return counts;
}

/** Wraps one command in a tracer that follows even children that close the hook's streams. */
export function withStrace(file, command) {
    return ["strace", "-ff", "-qq", "-s", "512", "-o", file,
        "-e", "trace=execve,execveat,clone,clone3,fork,vfork", ...command];
}

/** Reads the traced process tree and discards the raw traces of this synthetic call. */
export function readStrace(folder, prefix) {
    const processes = new Map();
    const parentOf = new Map();
    for (const file of readdirSync(folder).filter((name) => name.startsWith(`${prefix}.`))) {
        const pid = Number(file.slice(prefix.length + 1));
        const path = `${folder}/${file}`;
        const text = readFileSync(path, "utf8");
        rmSync(path);
        const programs = [];
        let report = false;
        for (const line of text.split("\n")) {
            const fork = /^(?:clone3?|fork|vfork)\(.*\)\s+= ([1-9]\d*)$/.exec(line);
            if (fork && !line.includes("CLONE_THREAD")) parentOf.set(Number(fork[1]), pid);

            const exec = /^execve(?:at)?\((?:[^,]+, )?"([^"]+)".*\)\s+= 0$/.exec(line);
            if (!exec) continue;

            const reports = /"[^"]*\/journal-file-report\.sh"/.test(line);
            report ||= reports;
            programs.push(reports ? "journal-file-report.sh" : basename(exec[1]));
        }
        processes.set(pid, { programs, report });
    }

    for (const [pid, parent] of parentOf) {
        const child = processes.get(pid) ?? { programs: [], report: false };
        child.parent = parent;
        processes.set(pid, child);
    }

    return countPrograms(processes);
}

/**
 * Follows only the replay's process trees in the privileged Mac event stream.
 * From a terminal with Full Disk Access, run this from the checkout root:
 * sudo env PATH="$PATH" node tests/Hooks/played-driver.mjs --replay-hooks eslogger
 */
export async function startEslogger() {
    if (process.platform !== "darwin" || process.getuid() !== 0) {
        throw new Error("Run this replay with eslogger as root on a Mac with Full Disk Access");
    }

    const logger = spawn("/usr/bin/eslogger", ["fork", "exec", "exit"], { stdio: ["ignore", "pipe", "inherit"] });
    let active;
    let failure;
    let markReady;
    const ready = new Promise((resolve) => { markReady = resolve; });
    const lines = createInterface({ input: logger.stdout });
    lines.on("line", (line) => {
        try {
            const message = JSON.parse(line);
            markReady();
            const pid = message.process?.audit_token?.pid;
            if (!active?.living.has(pid)) return;

            const { fork, exec, exit } = message.event;
            if (fork) {
                const child = fork.child.audit_token.pid;
                active.processes.set(child, { parent: pid, programs: [], report: false });
                active.living.add(child);
            }
            if (exec) {
                const process = active.processes.get(pid);
                const args = exec.args ?? [];
                const report = args.some((arg) => arg.endsWith("/journal-file-report.sh"));
                process.report ||= report;
                process.programs.push(report ? "journal-file-report.sh" : basename(exec.target.executable.path));
            }
            if (exit) {
                active.living.delete(pid);
                if (active.living.size === 0) active.finish();
            }
        } catch (error) {
            failure = error;
            active?.finish();
        }
    });
    logger.on("error", (error) => {
        failure = error;
        markReady();
        active?.finish();
    });
    logger.on("close", () => {
        failure ??= new Error("eslogger stopped");
        markReady();
        active?.finish();
    });

    // A short-lived process verifies that the logger can see events before the first hook.
    const probe = setInterval(() => spawn("/usr/bin/true", [], { detached: true, stdio: "ignore" }), 100);
    const startup = setTimeout(() => {
        failure ??= new Error("eslogger did not produce any events");
        markReady();
    }, 5000);
    await ready;
    clearInterval(probe);
    clearTimeout(startup);
    if (failure) {
        logger.kill();
        throw failure;
    }

    return {
        follow(pid) {
            const processes = new Map([[pid, { programs: [], report: false }]]);
            const living = new Set([pid]);
            let finish;
            const ended = new Promise((resolve) => { finish = resolve; });
            active = { processes, living, finish };

            return async () => {
                const timer = setTimeout(finish, 5000);
                await ended;
                clearTimeout(timer);
                active = undefined;
                if (failure) throw failure;
                if (living.size !== 0) throw new Error("Missing eslogger exit event");

                return countPrograms(processes);
            };
        },
        stop() { logger.kill(); },
    };
}
