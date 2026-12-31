<script setup lang="ts">
import SecondaryButton from "@components/button/SecondaryButton.vue";
import { translate } from "@shared/translate";
import type { ProjectReadRefusal } from "@generated/types/projects";
import RefusalState from "../RefusalState.vue";

/**
 * Why a file does not show, with Try again where that can help.
 */

// ----------[ Setup ]----------

defineProps<{
    refusal: ProjectReadRefusal;
}>();

const emit = defineEmits<{
    retry: [];
}>();

const FINAL: ProjectReadRefusal[] = ["preparing", "private", "link", "too_large"];
</script>

<template>
    <RefusalState :refusal="refusal" type="file">
        <template v-if="!FINAL.includes(refusal)" #actions>
            <SecondaryButton class="mt-3" @click="emit('retry')">
                {{ translate("code.frontend.file.try_again") }}
            </SecondaryButton>
        </template>
    </RefusalState>
</template>
