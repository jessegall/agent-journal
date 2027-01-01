// @vitest-environment happy-dom
import { createHash, pbkdf2Sync, webcrypto } from "node:crypto";
import { beforeEach, describe, expect, it, vi } from "vitest";

type Options = {
    onSuccess: (page: { flash: Record<string, unknown> }) => void;
    onError: (errors: Record<string, string>) => void;
    onNetworkError: () => boolean;
};

const post = vi.fn<(href: string, data: Record<string, unknown>, options: Options) => void>();
vi.mock("@inertiajs/vue3", () => ({ router: { post } }));

const { useIssueLink } = await import("./useIssueLink");

const approval = {
    href: "/artifacts/1/links",
    answer: "artifactLink",
    reviewed: { releaseId: "release" },
    manifestHash: "a".repeat(64),
    origin: "https://journal.example",
    generation: 2,
    lifetime: 7,
    withPassword: false,
};

/** Answers the post with a receipt for what it asked, changed as given. */
function answers(changes: Record<string, unknown> = {}): void {
    post.mockImplementation((_href, data, options) => {
        const asksPassword = data.passwordDigest !== undefined;
        const receipt = { operationId: data.operationId, generation: 3, origin: approval.origin, asksPassword };
        const artifactLink = { ...receipt, ...changes };

        options.onSuccess({ flash: { artifactLink } });
    });
}

describe("Making the link of an artifact", () => {
    beforeEach(() => {
        vi.clearAllMocks();
        vi.stubGlobal("crypto", webcrypto);
        window.isSecureContext = true;
    });

    it("sends the secret with its digest and forms the link with it", async () => {
        answers();

        const link = (await useIssueLink().create(approval)) as string;
        const sent = post.mock.calls[0][1];
        const secret = link.split("#")[1];

        expect(link).toBe(`https://journal.example/view#${secret}`);
        expect(secret).toMatch(/^[A-Za-z0-9_-]{43}$/);
        expect(sent.secretDigest).toBe(createHash("sha256").update(secret).digest("hex"));
        expect(sent.secret).toBe(secret);
        expect(sent).not.toHaveProperty("passwordDigest");
    });

    it("makes a password and sends only what the visitor's page would send of it, twice over", async () => {
        answers();
        const issue = useIssueLink();
        const link = (await issue.create({ ...approval, withPassword: true })) as string;
        const password = issue.password.value as string;
        const sent = post.mock.calls[0][1];
        const key = pbkdf2Sync(password, link.split("#")[1], 600000, 32, "sha256").toString("hex");

        expect(password).toMatch(/^[a-hj-km-np-z2-9]{12}$/);
        expect(sent.passwordDigest).toBe(createHash("sha256").update(key).digest("hex"));
        expect(JSON.stringify(sent)).not.toContain(password);
        expect(JSON.stringify(sent)).not.toContain(key);
    });

    it.each([
        { operationId: "another" },
        { generation: 4 },
        { origin: "https://elsewhere.example" },
        { asksPassword: true },
    ])("forms no link from a reply that is not its own: %o", async (changes) => {
        answers(changes);
        const issue = useIssueLink();

        expect(await issue.create(approval)).toBeNull();
        expect(issue.link.value).toBeNull();
        expect(issue.status.value).toBe("refused");
    });

    it("sends the same request again after a lost reply", async () => {
        post.mockImplementationOnce((_href, _data, options) => void options.onNetworkError());
        const issue = useIssueLink();

        expect(await issue.create(approval)).toBeNull();
        expect(issue.status.value).toBe("unconfirmed");

        answers();

        expect(await issue.retry()).toContain("/view#");
        expect(post.mock.calls[1][1]).toEqual(post.mock.calls[0][1]);
    });

    it("asks the same once more when another reload took the receipt", async () => {
        answers();
        post.mockImplementationOnce((_href, _data, options) => options.onSuccess({ flash: {} }));

        expect(await useIssueLink().create(approval)).toContain("/view#");
        expect(post.mock.calls[1][1]).toEqual(post.mock.calls[0][1]);
    });

    it("stays unconfirmed when the receipt is missing twice", async () => {
        post.mockImplementation((_href, _data, options) => options.onSuccess({ flash: {} }));
        const issue = useIssueLink();

        expect(await issue.create(approval)).toBeNull();
        expect(issue.status.value).toBe("unconfirmed");
        expect(post).toHaveBeenCalledTimes(2);
    });

    it("lets go of the link once a newer change replaced it", async () => {
        answers();
        const issue = useIssueLink();

        await issue.create(approval);
        issue.forgetAfter(3);

        expect(issue.link.value).not.toBeNull();

        issue.forgetAfter(4);

        expect(issue.link.value).toBeNull();
    });

    it("makes no secret on a page that is not secure", async () => {
        window.isSecureContext = false;
        const issue = useIssueLink();

        expect(await issue.create(approval)).toBeNull();
        expect(post).not.toHaveBeenCalled();
        expect(issue.status.value).toBe("refused");
    });
});
