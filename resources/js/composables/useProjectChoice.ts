import { computed, ref } from "vue";
import { useProject } from "@/composables/useProject";

/**
 * The project a new record belongs to, asked only while no project is selected: the projects, and Global after them
 * for a record that may belong to no project. The chosen one rides along in the record's request as its project.
 */
export function useProjectChoice(allowsGlobal: () => boolean) {
    const { projects, selected } = useProject();
    const project = ref<string | null>(null);
    const isRequested = computed(() => selected.value === null && projects.value.length > 0);
    const options = computed(() => {
        const choices = projects.value.map((each) => ({ value: each.id, label: each.label }));

        return allowsGlobal() ? [...choices, { value: "global", label: "Global" }] : choices;
    });

    /** The record's values with the chosen project added, when the dialog asked for one. */
    function withProject<Values extends object>(values: Values): Values | (Values & { project: string }) {
        return selected.value === null && project.value !== null ? { ...values, project: project.value } : values;
    }

    return { project, isAsked: isRequested, options, withProject };
}
