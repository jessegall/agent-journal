import { isDeepStrictEqual } from "node:util";

const utf8 = new TextDecoder("utf-8", { fatal: true, ignoreBOM: true });

/** Pairs requests by the input that sent them, their route, and their attempt on that route. */
function requestsByAttempt(inputs) {
    const requests = new Map();
    for (const { id, requests: sent } of inputs) {
        const attempts = new Map();
        for (const request of sent) {
            const attempt = (attempts.get(request.route) ?? 0) + 1;
            attempts.set(request.route, attempt);
            requests.set(`${id} ${request.route} #${attempt}`, request);
        }
    }

    return requests;
}

/** Reads the JSON only after capture and byte comparison, including the final newline. */
function readBody(request, side, id, failures) {
    try {
        if (request.body.at(-1) !== 10) throw new Error("Missing newline");

        return { value: JSON.parse(utf8.decode(request.body)) };
    } catch {
        failures.push(`broken ${side} body: ${id}`);

        return {};
    }
}

/** Compares request headers and preserves the one-to-one relationship between generated keys. */
function compareHeaders(before, after, keys, id, failures) {
    const { "journal-hook-key": left, ...leftHeaders } = before;
    const { "journal-hook-key": right, ...rightHeaders } = after;
    const generated = /^(journal\.\d+\.\d+)(\.plain)?$/;
    const leftKey = generated.exec(left);
    const rightKey = generated.exec(right);
    const mapped = leftKey && rightKey && leftKey[2] === rightKey[2]
        && (!keys.left.has(leftKey[1]) || keys.left.get(leftKey[1]) === rightKey[1])
        && (!keys.right.has(rightKey[1]) || keys.right.get(rightKey[1]) === leftKey[1]);

    if (mapped) {
        keys.left.set(leftKey[1], rightKey[1]);
        keys.right.set(rightKey[1], leftKey[1]);
    }

    if ((!mapped && (left !== right || leftKey || rightKey)) || !isDeepStrictEqual(leftHeaders, rightHeaders)) {
        failures.push(`different headers: ${id}`);
    }
}

/** Reports every invalid or unequal request, outcome, and per-input launch count. */
export function compareHookReplays(before, after) {
    const failures = [];
    const left = requestsByAttempt(before);
    const right = requestsByAttempt(after);
    const keys = { left: new Map(), right: new Map() };

    for (const id of new Set([...left.keys(), ...right.keys()])) {
        const first = left.get(id);
        const second = right.get(id);
        if (!first) failures.push(`extra request: ${id}`);
        if (!second) failures.push(`missing request: ${id}`);
        if (first && second && !first.body.equals(second.body)) failures.push(`different bytes: ${id}`);

        const expected = first && readBody(first, "baseline", id, failures);
        const actual = second && readBody(second, "replay", id, failures);
        if (!first || !second) continue;

        if ("value" in expected && "value" in actual && !isDeepStrictEqual(expected.value, actual.value)) {
            failures.push(`different JSON: ${id}`);
        }

        if (first.method !== second.method) failures.push(`different request method: ${id}`);
        compareHeaders(first.headers, second.headers, keys, id, failures);
    }

    const outcomes = after.map(({ id, result, state, programs }) => ({ id, result, state, programs }));
    for (const [index, input] of before.entries()) {
        const actual = outcomes[index];
        if (actual?.id !== input.id || !isDeepStrictEqual(actual.result, input.result)
            || !isDeepStrictEqual(actual.state, input.state)) {
            failures.push(`different hook outcome: ${input.id}`);
        }
        if (!isDeepStrictEqual(actual?.programs, input.programs)) failures.push(`different launches: ${input.id}`);
    }
    if (before.length !== outcomes.length) failures.push("different input count");

    return failures;
}
