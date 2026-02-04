<script setup lang="ts">
import { computed } from 'vue'
import { Button } from '@/components/ui/button'
import { Label } from '@/components/ui/label'

const props = defineProps<{
    disabled: boolean
    isExtracting: boolean
}>()

const emit = defineEmits<{
    (e: 'extract', counts: { P: number; D: number; C: number; A: number }): void
}>()

const counts = defineModel<{ P: number; D: number; C: number; A: number }>('counts', {
    required: true,
})

const roleConfig = [
    { key: 'P' as const, label: 'Portieri', min: 0, max: 3 },
    { key: 'D' as const, label: 'Difensori', min: 0, max: 8 },
    { key: 'C' as const, label: 'Centrocampisti', min: 0, max: 8 },
    { key: 'A' as const, label: 'Attaccanti', min: 0, max: 6 },
]

const getOptions = (min: number, max: number): number[] => {
    const options: number[] = []
    for (let i = min; i <= max; i++) {
        options.push(i)
    }
    return options
}

const totalPlayers = computed(() => {
    return counts.value.P + counts.value.D + counts.value.C + counts.value.A
})

const handleSubmit = () => {
    emit('extract', counts.value)
}
</script>

<template>
    <div class="bg-card rounded-xl border shadow-sm p-6">
        <h3 class="font-semibold text-lg mb-4">Configura Estrazione</h3>

        <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-6">
            <div v-for="role in roleConfig" :key="role.key" class="space-y-2">
                <Label :for="`select-${role.key}`" class="text-sm font-medium">
                    {{ role.label }}
                </Label>
                <select
                    :id="`select-${role.key}`"
                    v-model.number="counts[role.key]"
                    :disabled="disabled || isExtracting"
                    class="flex h-9 w-full rounded-md border border-input bg-background px-3 py-1 text-sm shadow-xs transition-colors focus-visible:outline-none focus-visible:border-ring focus-visible:ring-ring/50 focus-visible:ring-[3px] disabled:cursor-not-allowed disabled:opacity-50 dark:bg-input/30"
                >
                    <option
                        v-for="n in getOptions(role.min, role.max)"
                        :key="n"
                        :value="n"
                    >
                        {{ n }}
                    </option>
                </select>
            </div>
        </div>

        <div class="flex items-center justify-between">
            <p class="text-sm text-muted-foreground">
                Totale giocatori da estrarre: <span class="font-semibold">{{ totalPlayers }}</span>
            </p>
            <Button
                :disabled="disabled || isExtracting"
                @click="handleSubmit"
            >
                <span v-if="isExtracting" class="flex items-center gap-2">
                    <svg
                        class="animate-spin h-4 w-4"
                        xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                    >
                        <circle
                            class="opacity-25"
                            cx="12"
                            cy="12"
                            r="10"
                            stroke="currentColor"
                            stroke-width="4"
                        />
                        <path
                            class="opacity-75"
                            fill="currentColor"
                            d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                        />
                    </svg>
                    Estrazione in corso...
                </span>
                <span v-else>Estrai</span>
            </Button>
        </div>
    </div>
</template>
