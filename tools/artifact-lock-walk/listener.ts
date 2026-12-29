/**
 * Plays the outside: counts every name that is looked up, every connection, request and datagram that reaches it.
 * Names end in .lockwalk.test, which exists nowhere. The listener takes the place of the name server of the container it
 * runs in, answers those names itself and passes every other question on.
 */
import dgram from "node:dgram";
import { lookup } from "node:dns/promises";
import { readFileSync, writeFileSync } from "node:fs";
import net from "node:net";
import http from "node:http";
import os from "node:os";
import { FIRST_PORT, PROBES } from "./screens.ts";

export const DOMAIN = "lockwalk.test";

const RESOLVERS = "/etc/resolv.conf";

export type Heard = { probe: string; type: "lookup" | "connection" | "request" | "datagram"; during: string };

export class Listener {
    readonly heard: Heard[] = [];
    readonly ip = Object.values(os.networkInterfaces()).flat()
        .find((face) => face && face.family === "IPv4" && !face.internal)?.address ?? "127.0.0.1";

    /** What the walk does now, noted on everything that arrives. */
    during = "start";

    private readonly closers: (() => void)[] = [];

    note(probe: string, type: Heard["type"]): void {
        this.heard.push({ probe, type, during: this.during });
    }

    async open(): Promise<void> {
        await this.openNames();
        PROBES.forEach((probe, index) => this.openPort(probe, FIRST_PORT + index));
        await lookup(`journal.self.${DOMAIN}`);

        if (!this.heard.some((event) => event.type === "lookup")) {
            throw new Error("The listener hears no looked-up names, so no nought would mean anything.");
        }

        this.heard.length = 0;
    }

    close(): void {
        this.closers.splice(0).reverse().forEach((close) => close());
    }

    private openPort(probe: string, port: number): void {
        const web = http.createServer((_request, response) => {
            this.note(probe, "request");
            response.writeHead(200, { "Access-Control-Allow-Origin": "*", "Content-Type": "text/html" });
            response.end("arrived");
        });
        web.on("upgrade", (_request, socket) => {
            this.note(probe, "request");
            socket.destroy();
        });
        const server = net.createServer((socket) => {
            socket.on("error", () => {});
            this.note(probe, "connection");
            socket.once("data", (first) => {
                // A hello of TLS is the connection itself; there is nothing to answer it with.
                if (first[0] === 0x16) return socket.destroy();

                socket.pause();
                socket.unshift(first);
                web.emit("connection", socket);
                socket.resume();
            });
        });
        server.listen(port);
        const datagrams = dgram.createSocket("udp4");
        datagrams.on("message", () => this.note(probe, "datagram"));
        datagrams.bind(port);
        this.closers.push(() => server.close(), () => datagrams.close());
    }

    private async openNames(): Promise<void> {
        const before = readFileSync(RESOLVERS, "utf8");
        const upstream = /^nameserver\s+(\S+)/m.exec(before)?.[1];

        if (!upstream) throw new Error(`No name server stands in ${RESOLVERS}.`);

        const names = dgram.createSocket("udp4");
        names.on("message", (question, from) => this.answer(names, question, from, upstream));
        await new Promise<void>((ready, failed) => {
            names.once("error", failed);
            names.bind(53, "127.0.0.1", ready);
        });
        writeFileSync(RESOLVERS, "nameserver 127.0.0.1\n");
        this.closers.push(() => names.close(), () => writeFileSync(RESOLVERS, before));
    }

    private answer(names: dgram.Socket, question: Buffer, from: dgram.RemoteInfo, upstream: string): void {
        const labels: string[] = [];
        let at = 12;

        while (question[at]) {
            labels.push(question.toString("latin1", at + 1, at + 1 + question[at]));
            at += question[at] + 1;
        }

        const name = labels.join(".").toLowerCase();

        if (!name.endsWith(`.${DOMAIN}`)) {
            const onward = dgram.createSocket("udp4");
            onward.on("message", (answer) => {
                names.send(answer, from.port, from.address);
                onward.close();
            });
            onward.send(question, 53, upstream);

            return;
        }

        this.note(name.split(".")[0], "lookup");
        const isAddress = question.readUInt16BE(at + 1) === 1;
        const head = Buffer.from(question.subarray(0, 12));
        head.writeUInt16BE(0x8180, 2);
        head.writeUInt16BE(isAddress ? 1 : 0, 6);
        head.writeUInt32BE(0, 8);
        const record = Buffer.from([0xc0, 0x0c, 0, 1, 0, 1, 0, 0, 0, 1, 0, 4, ...this.ip.split(".").map(Number)]);
        const asked = question.subarray(12, at + 5);
        names.send(Buffer.concat(isAddress ? [head, asked, record] : [head, asked]), from.port, from.address);
    }
}
