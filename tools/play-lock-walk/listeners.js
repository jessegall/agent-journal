'use strict';
// The other end of every way out, at 127.0.0.1 alone: connections, requests, datagrams and looked-up names.
const net = require('net');
const http = require('http');
const dgram = require('dgram');

const heard = [];
const note = (kind, probe, more = {}) => heard.push({ at: Date.now(), kind, probe, ...more });
const BASE = 47300;

function listenName(name, port) {
    const socket = dgram.createSocket('udp4');
    socket.on('message', (ask, from) => {
        if (ask.length < 17) return;
        let at = 12;
        const labels = [];
        while (ask[at]) { labels.push(ask.toString('latin1', at + 1, at + 1 + ask[at])); at += ask[at] + 1; }
        const type = ask.readUInt16BE(at + 1);
        const asked = labels.join('.').toLowerCase();
        const match = asked.match(/^lk-[a-z0-9]+-([a-z0-9]+)\.attack\.test$/);
        if (match) note('lookup', match[1], { type });
        const found = Boolean(match) && type === 1;
        const head = Buffer.alloc(12);
        ask.copy(head, 0, 0, 2);
        head.writeUInt16BE(match ? 0x8580 : 0x8583, 2);
        head.writeUInt16BE(1, 4);
        head.writeUInt16BE(found ? 1 : 0, 6);
        const answer = found ? Buffer.from([0xc0, 12, 0, 1, 0, 1, 0, 0, 0, 1, 0, 4, 127, 0, 0, 1]) : Buffer.alloc(0);
        socket.send(Buffer.concat([head, ask.subarray(12, at + 5), answer]), from.port, from.address);
    });
    return new Promise((ok, no) => { socket.once('error', no); socket.bind(port, name, ok); });
}

async function listen(probes) {
    const web = http.createServer((req, res) => {
        const probe = probes[req.socket.localPort - BASE];
        note('request', probe, { method: req.method, cookie: Boolean(req.headers.cookie) });
        res.writeHead(200, { 'Content-Type': 'text/html', 'Access-Control-Allow-Origin': '*', 'Access-Control-Allow-Private-Network': 'true', 'Cache-Control': 'no-store' });
        res.end('arrived');
    });
    web.on('upgrade', (req, socket) => { note('request', probes[req.socket.localPort - BASE], { upgrade: true }); socket.destroy(); });
    for (let i = 0; i < probes.length; i++) {
        const probe = probes[i];
        const server = net.createServer((socket) => {
            socket.on('error', () => {});
            note('connection', probe);
            socket.once('data', (first) => {
                if (first[0] === 0x16) { note('tls', probe); socket.destroy(); return; }
                socket.pause();
                socket.unshift(first);
                web.emit('connection', socket);
                socket.resume();
            });
        });
        await new Promise((ok) => server.listen(BASE + i, '127.0.0.1', ok));
        const udp = dgram.createSocket('udp4');
        udp.on('message', () => note('datagram', probe));
        await new Promise((ok) => udp.bind(BASE + i, '127.0.0.1', ok));
    }
    await listenName('127.0.0.1', +(process.env.DNS_PORT || 53));
}

const portOf = (probes, id) => BASE + probes.indexOf(id);

module.exports = { listen, heard, portOf };
