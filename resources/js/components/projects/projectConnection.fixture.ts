import type { InstallationData } from "@generated/types/web";

export const projectConnection: InstallationData["projectConnection"] = {
    heading: "Add project",
    question: "Where is your project?",
    connectingFolder: "Connecting the folder",
    repository: { title: "Connect a GitHub repository", description: "Clone a repository into a new project", icon: "github", heading: "Connect to GitHub" },
    folder: { title: "Choose a folder", description: "Select a project from your files", icon: "folder", heading: "Choose a folder" },
    cli: { title: "Connect your local project", description: "Connect a project on your machine", icon: "laptop", heading: "Connect your local project" },
    instructions: ["Connect a folder on your machine", "Agents use your local Claude Code or Codex"],
};
