<script setup lang="ts">
import { router, setLayoutProps } from "@inertiajs/vue3";
import Button from "@library/Button";
import EmptyState from "@library/EmptyState";
import ReaderStart from "@library/ReaderStart";
import ListReaderLayout from "@library/ListReaderLayout";
import ListRow from "@library/ListRow";
import PageHeader from "@library/PageHeader";
import SettingGroup from "@library/SettingGroup";
import SettingRow from "@library/SettingRow";
import Toggle from "@library/Toggle";
import { useListQuery } from "@library/useListQuery";
import type { ProjectsPage } from "@library/CoreTypes";
import { link as linkRoute } from "@generated/routes/connections/projects";
import { saveSettings } from "@library/settingRoutes";
import ConnectedProjectsPart from "./ConnectedProjectsPart.vue";
import ProjectReader from "./partials/ProjectReader.vue";

/**
 * The owner's projects, and the one shown beside them: the agents working in it, and the others to assign to it. At
 * its link address the reader holds the connected projects instead, with the switch that lets other machines connect.
 */
const props = defineProps<{
    projects: NonNullable<ProjectsPage["projects"]>;
    shown: ProjectsPage["shown"];
    connections: ProjectsPage["connections"];
    remoteProjects: ProjectsPage["remoteProjects"];
}>();
const { visit } = useListQuery();

function switchRemoteProjects(isOn: boolean): void {
    const remote = props.remoteProjects;

    if (!remote) {
        return;
    }

    router.post(
        saveSettings.url(),
        { owner: remote.owner, group: remote.group, revision: remote.revision, [remote.key]: isOn ? "1" : "0" },
        { preserveScroll: true, preserveState: true },
    );
}

setLayoutProps({ title: "Projects" });
</script>

<template>
    <template v-if="projects.length === 0 && !connections">
        <div class="relative h-full">
            <EmptyState title="No projects" text="Link a project to give it agents." icon="folder" fill>
                <Button size="small" :href="linkRoute()" data-link-project>Link a project</Button>
            </EmptyState>
        </div>
    </template>
    <template v-else>
        <ListReaderLayout
            :narrow-shows="shown || connections ? 'reader' : 'list'"
            :back="{ href: '?', label: 'Projects' }"
        >
            <template #top>
                <PageHeader title="Projects" :count="projects.length">
                    <template #actions>
                        <Button size="small" :href="linkRoute()" data-link-project>Link a project</Button>
                    </template>
                </PageHeader>
            </template>
            <template #list>
                <ul role="list" data-projects>
                    <template v-for="project in projects" :key="project.id">
                        <li>
                            <ListRow
                                opens
                                :selected="project.id === shown?.project.id"
                                @click="visit({ shown: project.id, assignedPage: null, otherPage: null })"
                            >
                                <template #title>{{ project.label }}</template>
                            </ListRow>
                        </li>
                    </template>
                </ul>
            </template>
            <template #reader>
                <template v-if="connections">
                    <div class="flex flex-col gap-3 p-4" data-project-links>
                        <template v-if="remoteProjects">
                            <SettingGroup label="Projects on other machines">
                                <SettingRow
                                    title="Connect projects on other machines"
                                    hint="Let projects on other computers connect to this journal."
                                >
                                    <Toggle
                                        :model-value="remoteProjects.isOn"
                                        label="Connect projects on other machines"
                                        data-remote-projects
                                        @update:model-value="switchRemoteProjects"
                                    />
                                </SettingRow>
                            </SettingGroup>
                        </template>
                        <SettingGroup label="Connected projects">
                            <template v-if="connections.projects"
                                ><ConnectedProjectsPart v-bind="connections.projects"
                            /></template>
                            <template v-else
                                ><p role="alert">{{ connections.refusal }}</p></template
                            >
                        </SettingGroup>
                    </div>
                </template>
                <template v-else-if="shown">
                    <ProjectReader :reader="shown" />
                </template>
                <template v-else>
                    <ReaderStart icon="folder" title="Projects" text="Each project is a folder or repository agents work in. Choose one to see its agents.">
                        <Button size="small" :href="linkRoute()">Link a project</Button>
                    </ReaderStart>
                </template>
            </template>
        </ListReaderLayout>
    </template>
</template>
