import type { IconName } from "@components/icon/Icon.vue";

export type LinkWay = "repository" | "folder" | "cli";

export const projectWays: Record<LinkWay, { title: string; description: string; icon: IconName }> = {
    repository: {
        title: "Choose a GitHub repo",
        description: "Start from a repository on GitHub.",
        icon: "github",
    },
    folder: {
        title: "Choose a folder",
        description: "Link a folder already on this machine.",
        icon: "folder",
    },
    cli: {
        title: "Connect using CLI",
        description: "Run a one-time command inside the folder.",
        icon: "term",
    },
};
