<script setup lang="ts">
import { ref } from "vue";
import DangerButton from "@components/button/DangerButton.vue";
import DangerOutlineButton from "@components/button/DangerOutlineButton.vue";
import GhostButton from "@components/button/GhostButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import { translate } from "@shared/translate";

/**
 * The end of a profile's page, where it is deleted: Delete asks again in the same row, and only the second Delete
 * deletes.
 */

// ----------[ Setup ]----------

defineProps<{
    name: string;
}>();

const emit = defineEmits<{
    delete: [];
}>();

// ----------[ State ]----------

const isAsking = ref(false);

// ----------[ Methods ]----------

function confirm(): void {
    isAsking.value = false;
    emit("delete");
}
</script>

<template>
    <div class="px-6 py-4" data-profile-danger>
        <TitledSection :title="translate('profiles.frontend.profile_danger.title')" :level="3" compact>
            <div class="flex min-h-10 items-center gap-2 rounded-card border border-danger-line px-3 py-2">
                <template v-if="isAsking">
                    <span class="min-w-0 flex-1 truncate text-field text-text" role="alert">
                        {{ translate("profiles.frontend.profile_danger.question", { name }) }}
                    </span>
                    <DangerButton size="small" data-profile-delete-confirm @click="confirm">
                        {{ translate("profiles.frontend.profile_danger.delete") }}
                    </DangerButton>
                    <GhostButton size="small" @click="isAsking = false">
                        {{ translate("profiles.frontend.profile_danger.cancel") }}
                    </GhostButton>
                </template>
                <template v-else>
                    <span class="min-w-0 flex-1 text-field text-text">
                        {{ translate("profiles.frontend.profile_danger.delete_profile") }}
                    </span>
                    <DangerOutlineButton size="small" data-profile-delete @click="isAsking = true">
                        {{ translate("profiles.frontend.profile_danger.delete") }}
                    </DangerOutlineButton>
                </template>
            </div>
        </TitledSection>
    </div>
</template>
