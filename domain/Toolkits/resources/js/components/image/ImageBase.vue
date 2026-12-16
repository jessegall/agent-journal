<script setup lang="ts">
import { computed } from "vue";
import Icon from "@components/icon/Icon.vue";
import CommandNames from "./CommandNames.vue";
import { translate } from "@shared/translate";

/**
 * The base of an image: the commands every agent on the driver has, under a lock as nothing takes them away.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    line: string;
    commands: readonly string[];
}>();

// ----------[ Computed ]----------

const named = computed(() => props.commands.map((name) => ({ name, isLeftOut: false, isClashing: false })));
</script>

<template>
    <div class="flex items-start gap-1 bg-chip pt-2.5 pr-4 pb-3 pl-3" data-image-base>
        <span class="grid h-5.5 w-6.5 flex-none place-items-center text-text-3"><Icon name="lock" :size="15" /></span>
        <div class="min-w-0 flex-1">
            <p class="text-body">
                <span class="font-medium">{{ translate("toolkits.frontend.image.base") }}</span>
                {{ " " }}
                <span class="text-small text-text-3">{{ line }}</span>
            </p>
            <CommandNames :commands="named" />
        </div>
    </div>
</template>
