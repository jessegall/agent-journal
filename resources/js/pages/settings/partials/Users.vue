<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import CopyButton from "@components/button/CopyButton.vue";
import PageActionButton from "@components/button/PageActionButton.vue";
import PageActionIconButton from "@components/button/PageActionIconButton.vue";
import PrimaryButton from "@components/button/PrimaryButton.vue";
import SettingGroup from "@components/display/SettingGroup.vue";
import Field from "@components/form/Field.vue";
import { translate } from "@shared/translate";
import type { UsersData } from "@/generated/types/core";

/**
 * The Users section: everyone who can sign in, with what an owner can do with them and the link of who has not joined
 * yet, and under them the form that adds someone.
 */

// ----------[ Setup ]----------

const props = defineProps<{
    users: UsersData;
}>();

defineOptions({
    inheritAttrs: false,
});

// ----------[ State ]----------

const form = useForm({ firstName: "", lastName: "", email: "" });

// ----------[ Methods ]----------

function add(): void {
    form.post(props.users.addHref, { preserveScroll: true, onSuccess: () => form.reset() });
}
</script>

<template>
    <section class="flex max-w-190 flex-col gap-8 px-4 py-4 @2xl/page:px-8" data-users>
        <ul class="m-0 flex list-none flex-col p-0">
            <li
                v-for="user in users.users"
                :key="user.id"
                class="flex flex-wrap items-center gap-x-4 gap-y-2 border-b border-line py-3"
                data-user
            >
                <div class="flex min-w-50 flex-1 flex-col">
                    <span class="truncate text-body font-medium text-text">{{ user.name }}</span>
                    <span class="truncate text-small text-text-3">{{ user.email }}</span>
                </div>
                <span class="text-small text-text-2" data-user-role>{{ user.role }}</span>
                <div class="flex flex-wrap items-center gap-2">
                    <CopyButton
                        v-if="user.joinHref"
                        :text="user.joinHref"
                        :copy-label="translate('core.frontend.settings.users.copy_link')"
                    />
                    <PageActionButton v-if="user.changeRole" :action="user.changeRole" />
                    <PageActionIconButton v-if="user.delete" :action="user.delete" icon="trash" />
                </div>
            </li>
        </ul>
        <SettingGroup
            :title="translate('core.frontend.settings.users.add_title')"
            :line="translate('core.frontend.settings.users.add_line')"
        >
            <form class="flex flex-col gap-4 pt-2" data-add-user @submit.prevent="add">
                <div class="grid gap-4 @2xl/page:grid-cols-2">
                    <Field
                        v-model="form.firstName"
                        :label="translate('core.frontend.settings.users.first_name')"
                        :error="form.errors.firstName"
                        autocomplete="off"
                    />
                    <Field
                        v-model="form.lastName"
                        :label="translate('core.frontend.settings.users.last_name')"
                        :error="form.errors.lastName"
                        autocomplete="off"
                    />
                </div>
                <Field
                    v-model="form.email"
                    :label="translate('core.frontend.settings.users.email')"
                    :error="form.errors.email"
                    autocomplete="off"
                />
                <PrimaryButton class="self-start" type="submit" :disabled="form.processing">
                    {{ translate("core.frontend.settings.users.add") }}
                </PrimaryButton>
            </form>
        </SettingGroup>
    </section>
</template>
