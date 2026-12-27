<script setup lang="ts">
import PrimaryButton from "@components/button/PrimaryButton.vue";
import StepButtons from "@components/layout/StepButtons.vue";
import { translate } from "@shared/translate";
import { useDialog } from "@shared/useDialog";
import type { UserAddedDialog } from "@/generated/types/core";
import JoinLink from "./JoinLink.vue";
import UserFace from "./UserFace.vue";

/**
 * The last step of adding someone: the link to send them.
 */

// ----------[ Setup ]----------

defineProps<Pick<UserAddedDialog, "user">>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ Composables ]----------

const { close } = useDialog();
</script>

<template>
    <div class="flex flex-col gap-4 px-4 py-4" data-user-added>
        <div class="flex items-center gap-3">
            <UserFace :user="user" />
            <div class="min-w-0" role="status">
                <p class="m-0 truncate text-empty font-semibold text-text">
                    {{ translate("core.frontend.users.added", { name: user.name }) }}
                </p>
                <p class="m-0 text-small text-text-3">{{ translate("core.frontend.users.link_line") }}</p>
            </div>
        </div>
        <template v-if="user.joinHref">
            <JoinLink :href="user.joinHref" :name="user.name" takes-focus />
        </template>
        <p class="m-0 text-small text-text-3">
            {{ translate("core.frontend.users.no_email", { name: user.firstName }) }}
        </p>
        <StepButtons>
            <PrimaryButton @click="close">{{ translate("core.frontend.users.done") }}</PrimaryButton>
        </StepButtons>
    </div>
</template>
