import { mkdirSync, mkdtempSync, realpathSync, rmSync, writeFileSync } from "node:fs";
import { tmpdir } from "node:os";
import { dirname, join } from "node:path";
import { afterEach, beforeEach, expect, it, vi } from "vitest";
import { createServer, type ViteDevServer } from "vite";
import { replacedFiles } from "../../../vite.replaced-files";

const OWN = "domain/Notes/resources/js/List.vue";
const REPLACEMENT = `vendor/acme/box-labels/replaces/${OWN}`;
const PAGE = "resources/js/page.ts";

let root: string;
let server: ViteDevServer;

beforeEach(() => {
    root = realpathSync(mkdtempSync(join(tmpdir(), "replaced-files-")));
});

afterEach(async () => {
    await server.close();
    vi.unstubAllEnvs();
    rmSync(root, { recursive: true });
});

/**
 * A journal of these files with the development server on it.
 */
async function serve(...paths: string[]): Promise<void> {
    for (const path of paths) {
        mkdirSync(dirname(join(root, path)), { recursive: true });
        writeFileSync(join(root, path), "");
    }

    server = await createServer({
        root,
        configFile: false,
        logLevel: "silent",
        appType: "custom",
        optimizeDeps: { noDiscovery: true },
        server: { middlewareMode: true, watch: null, ws: false },
        plugins: [replacedFiles(root)],
    });
}

/**
 * The file the importer gets for the source, from the root of the journal.
 */
async function resolved(source: string, importer: string): Promise<string | undefined> {
    const found = await server.pluginContainer.resolveId(source, join(root, importer));

    return found?.id.replace(`${root}/`, "");
}

it("gives the file of the package for the file of the journal at the same path", async () => {
    await serve(OWN, REPLACEMENT, PAGE);

    expect(await resolved("../../domain/Notes/resources/js/List.vue", PAGE)).toBe(REPLACEMENT);
});

it("gives the file of the package the journal's own", async () => {
    await serve(OWN, REPLACEMENT);

    expect(await resolved(join(root, OWN), REPLACEMENT)).toBe(`${OWN}?own`);
});

it("gives the file of a package that is tried without being installed", async () => {
    const tried = "packages/box-labels";

    vi.stubEnv("JOURNAL_REPLACEMENTS_FROM", join(root, tried));
    await serve(OWN, `${tried}/replaces/${OWN}`, PAGE);

    expect(
        await resolved("../../domain/Notes/resources/js/List.vue", PAGE),
    ).toBe(`${tried}/replaces/${OWN}`);
});

it("leaves every file as it is without such a package", async () => {
    await serve(OWN, PAGE);

    expect(await resolved("../../domain/Notes/resources/js/List.vue", PAGE)).toBe(OWN);
});
