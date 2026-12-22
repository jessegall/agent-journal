<script setup lang="ts">
import Spinner from "@components/feedback/Spinner.vue";
import Icon from "@components/icon/Icon.vue";
import SwitchCase from "@components/tabs/SwitchCase.vue";
import { translate } from "@shared/translate";
import type { SaveStatus } from "../../composables/profileSaves";

/**
 * Saving with a spinner while a change of a profile saves, and Saved with a tick for a moment once it is done.
 */

// ----------[ Setup ]----------

defineProps<{
    status: SaveStatus;
}>();
</script>

<template>
    <span class="flex items-center gap-1.5 text-small text-text-3" role="status" data-profile-save>
        <SwitchCase :value="status">
            <template #saving>
                <Spinner size="sm" />
                {{ translate("profiles.frontend.profile_save.saving") }}
            </template>
            <template #saved>
                <Icon name="tick" :size="13" bold class="text-tone-good" />
                {{ translate("profiles.frontend.profile_save.saved") }}
            </template>
        </SwitchCase>
    </span>
</template>
