<script setup lang="ts">
import IconButton from "@components/button/IconButton.vue";
import SectionLine from "@components/list/SectionLine.vue";
import { translate } from "@shared/translate";
import PluginPathEntry from "./PluginPathEntry.vue";

/**
 * A list of file patterns, each with its remove, and a line to add one; it gives the whole list with each change.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    paths: readonly string[];
    disabled?: boolean;
}>();

const emit = defineEmits<{
    change: [paths: string[]];
}>();

// ----------[ Methods ]----------

function add(path: string): void {
    if (!props.paths.includes(path)) emit("change", [...props.paths, path]);
}

function remove(path: string): void {
    emit(
        "change",
        props.paths.filter((other) => other !== path),
    );
}
</script>

<template>
    <ul>
        <template v-for="path in paths" :key="path">
            <SectionLine icon="folder" :name="path" code>
                <template v-if="!disabled">
                    <IconButton
                        icon="close"
                        size="sm"
                        :label="translate('plugins.frontend.plugin_paths.remove', { path })"
                        @click="remove(path)"
                    />
                </template>
            </SectionLine>
        </template>
    </ul>
    <template v-if="!disabled"><PluginPathEntry @add="add" /></template>
</template>
