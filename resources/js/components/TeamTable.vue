<script setup lang="ts">
import type { HTMLAttributes } from 'vue'
import { computed } from 'vue'
import { cn } from '@/lib/utils'

export interface Player {
    role: 'P' | 'D' | 'C' | 'A'
    name: string
    team: string
    cost: number
    hasAsterisk: boolean
}

export interface Team {
    name: string
    players: Player[]
    creditsRemaining: number
}

const props = defineProps<{
    team: Team
    extractedPlayers: Player[]
    isAnimating: boolean
    flickeringIndices: number[]
    class?: HTMLAttributes['class']
}>()

const roleOrder = ['P', 'D', 'C', 'A'] as const
const roleLabels: Record<string, string> = {
    P: 'Portieri',
    D: 'Difensori',
    C: 'Centrocampisti',
    A: 'Attaccanti',
}

const playersByRole = computed(() => {
    const grouped: Record<string, Player[]> = { P: [], D: [], C: [], A: [] }
    for (const player of props.team.players) {
        grouped[player.role].push(player)
    }
    return grouped
})

const isExtracted = (player: Player): boolean => {
    return props.extractedPlayers.some(
        (p) => p.name === player.name && p.role === player.role
    )
}

const isFlickering = (playerIndex: number): boolean => {
    return props.flickeringIndices.includes(playerIndex)
}

const getPlayerIndex = (role: string, indexInRole: number): number => {
    let index = 0
    for (const r of roleOrder) {
        if (r === role) {
            return index + indexInRole
        }
        index += playersByRole.value[r].length
    }
    return index
}
</script>

<template>
    <div
        :class="
            cn(
                'bg-card rounded-xl border shadow-sm overflow-hidden',
                props.class
            )
        "
    >
        <div class="bg-muted/50 px-4 py-3 border-b">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-lg">{{ team.name }}</h3>
                <span class="text-sm text-muted-foreground">
                    Crediti: {{ team.creditsRemaining }}
                </span>
            </div>
        </div>

        <div class="p-4">
            <div
                v-for="role in roleOrder"
                :key="role"
                class="mb-4 last:mb-0"
            >
                <h4 class="text-sm font-medium text-muted-foreground mb-2">
                    {{ roleLabels[role] }}
                </h4>
                <div class="space-y-1">
                    <div
                        v-for="(player, idx) in playersByRole[role]"
                        :key="`${player.name}-${idx}`"
                        :class="[
                            'flex items-center justify-between px-3 py-2 rounded-lg text-sm transition-all duration-300',
                            isExtracted(player) && player.hasAsterisk
                                ? 'bg-orange-100 dark:bg-orange-900/30 border-2 border-orange-400 dark:border-orange-600'
                                : isExtracted(player)
                                  ? 'bg-green-100 dark:bg-green-900/30 border-2 border-green-400 dark:border-green-600'
                                  : isFlickering(getPlayerIndex(role, idx))
                                    ? 'bg-blue-100 dark:bg-blue-900/30'
                                    : 'bg-muted/30 hover:bg-muted/50',
                        ]"
                    >
                        <div class="flex items-center gap-2">
                            <span
                                v-if="player.hasAsterisk"
                                class="text-orange-500 font-bold"
                                title="Giocatore non più in campionato"
                            >
                                *
                            </span>
                            <span :class="{ 'font-medium': isExtracted(player) }">
                                {{ player.name }}
                            </span>
                        </div>
                        <div class="flex items-center gap-3 text-muted-foreground">
                            <span>{{ player.team }}</span>
                            <span class="w-8 text-right">{{ player.cost }}</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>
