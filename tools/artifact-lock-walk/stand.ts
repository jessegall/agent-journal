/**
 * The same screens in a page of its own with the hostile source in a frame: free without any lock, or with the journal's
 * headers and frame attributes only, to see what they hold by themselves. The journal has no such switch.
 */
import http from "node:http";
import { SIZE } from "./screens.ts";

export type Lock = { headers: Record<string, string>; sandbox: string; referrerPolicy: string };

export type Pages = { document: (screen: string) => string };

export class Stand {
    readonly origin = "http://127.0.0.1:47100";

    /** The lock of the journal, once a screen of it was seen. */
    lock: Lock | null = null;
    pages: Pages = { document: () => "" };

    private readonly server = http.createServer((request, response) => this.answer(request, response));
    private readonly heardJournal: () => void;

    constructor(heardJournal: () => void) {
        this.heardJournal = heardJournal;
    }

    open(): Promise<void> {
        return new Promise((ready) => this.server.listen(47100, "127.0.0.1", ready));
    }

    close(): void {
        this.server.closeAllConnections();
        this.server.close();
    }

    pageOf(screen: string, withHeaders: boolean): string {
        return `${this.origin}/page?screen=${screen}${withHeaders ? "&headers=1" : ""}`;
    }

    private answer(request: http.IncomingMessage, response: http.ServerResponse): void {
        const url = new URL(request.url ?? "/", this.origin);
        const screen = url.searchParams.get("screen") ?? "";
        const lock = url.searchParams.has("headers") ? this.lock : null;

        if (url.pathname === "/journal") {
            if (request.headers.cookie) this.heardJournal();
            response.end("arrived");
        } else if (url.pathname === "/page") {
            const locked = lock ? ` sandbox="${lock.sandbox}" referrerpolicy="${lock.referrerPolicy}"` : "";
            const src = `/screen?screen=${screen}${lock ? "&headers=1" : ""}`;
            response.writeHead(200, { "Content-Type": "text/html", "Set-Cookie": "session=walk; Path=/" });
            response.end(`<!doctype html><body style="margin:0"><iframe${locked} width="${SIZE.width}" `
                + `height="${SIZE.height}" style="border:0" src="${src}"></iframe></body>`);
        } else if (url.pathname === "/screen") {
            response.writeHead(200, lock?.headers ?? { "Content-Type": "text/html; charset=utf-8" });
            response.end(this.pages.document(screen));
        } else {
            response.writeHead(404);
            response.end();
        }
    }
}
