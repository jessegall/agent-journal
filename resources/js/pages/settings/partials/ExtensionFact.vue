<script setup lang="ts">
import { Link } from "@inertiajs/vue3";
import { computed } from "vue";
import SettingsFact from "@components/settings/SettingsFact.vue";
import ExtensionFactText from "./ExtensionFactText.vue";
import type { ExtensionFactData } from "@/generated/types/core";

/**
 * One fact of a version of an extension: its value, with the page it names and the texts it brings.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    fact: ExtensionFactData;
}>();

// ----------[ Computed ]----------

const term = computed(() => (props.fact.count === null ? props.fact.label : `${props.fact.label} ${props.fact.count}`));
</script>

<template>
    <SettingsFact :term="term">
        {{ fact.value }}
        <template v-if="fact.href">
            <Link :href="fact.href" class="ml-1 text-text underline">{{ fact.linkLabel }}</Link>
        </template>
        <template v-for="text in fact.texts" :key="text.name">
            <ExtensionFactText :text="text" />
        </template>
    </SettingsFact>
</template>
