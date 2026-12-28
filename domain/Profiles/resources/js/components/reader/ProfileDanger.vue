<script setup lang="ts">
import PageActionButton from "@components/button/PageActionButton.vue";
import TitledSection from "@components/display/TitledSection.vue";
import type { PageActionData } from "@generated/types/core";
import { translate } from "@shared/translate";

/**
 * The end of a profile's page, where it is deleted: Delete asks first, as for every other record.
 */

// ----------[ Setup ]----------

defineProps<{
    action: PageActionData;
}>();
</script>

<template>
    <div class="px-6 py-4" data-profile-danger>
        <TitledSection :title="translate('profiles.frontend.profile_danger.title')" :level="3" compact>
            <div class="flex min-h-10 items-center gap-2 rounded-card border border-danger-line px-3 py-2">
                <span class="min-w-0 flex-1 text-field text-text">
                    {{ translate("profiles.frontend.profile_danger.delete_profile") }}
                </span>
                <PageActionButton :action="action" is-outlined data-profile-delete />
            </div>
        </TitledSection>
    </div>
</template>
