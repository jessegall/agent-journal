<script setup lang="ts">
import { useForm } from "@inertiajs/vue3";
import Field from "@components/form/Field.vue";
import Input from "@components/form/Input.vue";

/**
 * The page that makes a note.
 */
const values = useForm({ title: "" });
</script>

<template>
    <main>
        <section>
            <form>
                <div>
                    <div>
                        <Field label="Title">
                            <Input v-model="values.title" />
                        </Field>
                    </div>
                </div>
            </form>
        </section>
    </main>
</template>
