import type { IconName } from "@components/icon/Icon.vue";

export type LinkWay = "repository" | "folder" | "cli";

/** Each way into a project as its card offers it, and the dialog's title once the way is open. */
export const projectWays: Record<LinkWay, { title: string; description: string; icon: IconName; heading: string }> = {
    repository: {
        title: "Connect a GitHub repository",
        description: "Clone a repository into a new project.",
        icon: "github",
        heading: "Connect to GitHub",
    },
    folder: {
        title: "Choose a folder",
        description: "Select a project from your files.",
        icon: "folder",
        heading: "Choose a folder",
    },
    cli: {
        title: "Connect your local project",
        description: "Connect a project on your machine.",
        icon: "laptop",
        heading: "Connect your local project",
    },
};

/** What connecting a project on its own machine means, as the local way lists it before its command. */
export const localProjectSteps = [
    "Agents run in your project's folder on your machine.",
    "They use your Claude Code or Codex login.",
    "Push it later to also run it on the server.",
];
