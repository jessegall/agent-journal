<script lang="ts">
import { ref } from "vue";

const busy = ref(false);
</script>

<script setup lang="ts">
import { router } from "@inertiajs/vue3";

function send(): void {
    router.post("/notes", {}, { headers: { "Idempotency-Key": "made by hand" } });
}
</script>
