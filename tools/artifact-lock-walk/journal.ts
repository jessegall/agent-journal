/**
 * What the walk does in the journal as its owner. It publishes through the journal's MCP address for a signed-in user:
 * the tools artifacts_create and artifacts_publish an agent uses, with their commands, writer and container. Only who
 * asks differs, and that changes no byte of a screen.
 */
import assert from "node:assert/strict";
import type { Page } from "playwright";
import { base } from "../walk-session/session.ts";
import { type Attack, SIZE } from "./screens.ts";

async function tokenOf(page: Page): Promise<string> {
    const cookie = (await page.context().cookies(base)).find((one) => one.name === "XSRF-TOKEN");
    assert.ok(cookie, "The journal gave no token for a request.");

    return decodeURIComponent(cookie.value);
}

/** Runs one tool of the journal and gives what it answered; a refusal fails. */
export async function tool<T = Record<string, string>>(
    page: Page,
    name: string,
    values: Record<string, unknown>,
): Promise<T> {
    const response = await page.context().request.post(`${base}/mcp`, {
        headers: { Accept: "application/json, text/event-stream", "X-XSRF-TOKEN": await tokenOf(page) },
        data: { jsonrpc: "2.0", id: 1, method: "tools/call", params: { name, arguments: values } },
    });
    const body = await response.text();
    assert.ok(response.ok(), `${name} answered ${response.status()}.`);
    const line = body.startsWith("{") ? body : body.split("\n").filter((one) => one.startsWith("data:") && one.includes('"result"')).map((one) => one.slice(5))[0];
    const answer = JSON.parse(line ?? "{}");
    const text: string = answer.result?.content?.[0]?.text ?? "";
    assert.ok(answer.result && !answer.result.isError, `${name} was refused: ${text || body.slice(0, 400)}`);

    try {
        return JSON.parse(text) as T;
    } catch {
        return text as T;
    }
}

/** Publishes the screens as one design and gives its id. */
export async function publish(page: Page, title: string, attack: Attack): Promise<string> {
    const names = Object.keys(attack.screens);
    const index = {
        rows: [{ title: "Attack", screens: names.map((name) => ({ name, title: name, size: [SIZE.width, SIZE.height] })) }],
        sources: [],
    };
    const files = [
        { path: "artifact.json", text: JSON.stringify(index) },
        { path: "style.css", text: attack.style },
        ...names.map((name) => ({ path: `screens/${name}.html`, text: attack.screens[name].body })),
        ...Object.entries(attack.parts).map(([name, text]) => ({ path: `parts/${name}.html`, text })),
    ];
    const made = await tool(page, "artifacts_create", { type: "design", title });
    await tool(page, "artifacts_publish", { artifact: made.id, basedOn: 0, change: "The attack", files });

    return made.id;
}

/** A second version with one more word, so the first is an older one. */
export async function publishAgain(page: Page, artifact: string, attack: Attack): Promise<void> {
    const [name] = Object.keys(attack.screens);
    const files = [{ path: `screens/${name}.html`, text: `${attack.screens[name].body}<p>again</p>` }];
    await tool(page, "artifacts_publish", { artifact, basedOn: 1, change: "Again", files });
}

/** Shares the artifact with these users alone, written actor:id, as the dialog Share on its page does; none ends it. */
export async function shareWith(page: Page, artifact: string, audiences: string[]): Promise<void> {
    const address = `${base}/actions/ShareRecordWithOnlyCommand?record=artifact:${artifact}`;
    const response = await page.context().request.post(address, {
        headers: { Accept: "application/json", "X-XSRF-TOKEN": await tokenOf(page) },
        data: { audiences },
    });
    assert.ok(response.ok(), `Sharing the artifact answered ${response.status()}.`);
}

export async function remove(page: Page, artifact: string): Promise<void> {
    const response = await page.context().request.post(`${base}/actions/DeleteArtifactCommand/${artifact}`, {
        headers: { Accept: "application/json", "X-XSRF-TOKEN": await tokenOf(page) },
    });
    assert.ok(response.ok(), `Deleting the artifact answered ${response.status()}.`);
}
