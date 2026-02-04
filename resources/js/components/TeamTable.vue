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

const sortedPlayers = computed(() => {
    return [...props.team.players].sort((a, b) => {
        return roleOrder.indexOf(a.role) - roleOrder.indexOf(b.role)
    })
})

const isExtracted = (player: Player): boolean => {
    return props.extractedPlayers.some(
        (p) => p.name === player.name && p.role === player.role
    )
}

const isFlickering = (playerIndex: number): boolean => {
    return props.flickeringIndices.includes(playerIndex)
}

const roleColors: Record<string, string> = {
    P: 'text-yellow-600 dark:text-yellow-400',
    D: 'text-green-600 dark:text-green-400',
    C: 'text-blue-600 dark:text-blue-400',
    A: 'text-red-600 dark:text-red-400',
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
        <div class="bg-muted/50 px-3 py-2 border-b">
            <div class="flex items-center justify-between">
                <h3 class="font-semibold text-sm truncate">{{ team.name }}</h3>
                <span class="text-xs text-muted-foreground whitespace-nowrap ml-2">
                    {{ team.creditsRemaining }}
                </span>
            </div>
        </div>

        <div class="text-xs">
            <div
                v-for="(player, idx) in sortedPlayers"
                :key="`${player.name}-${idx}`"
                :class="[
                    'flex items-center px-2 py-1 border-b last:border-b-0 transition-all duration-300',
                    isExtracted(player) && player.hasAsterisk
                        ? 'bg-orange-100 dark:bg-orange-900/30 border-l-2 border-l-orange-400 dark:border-l-orange-600'
                        : isExtracted(player)
                          ? 'bg-violet-100 dark:bg-violet-900/30 border-l-2 border-l-violet-400 dark:border-l-violet-600'
                          : isFlickering(idx)
                            ? 'bg-cyan-100 dark:bg-cyan-900/30'
                            : '',
                ]"
            >
                <span :class="['w-4 font-bold shrink-0', roleColors[player.role]]">{{ player.role }}</span>
                <span
                    :class="[
                        'flex-1 truncate',
                        isExtracted(player) ? 'font-medium' : '',
                        player.hasAsterisk ? 'text-orange-600 dark:text-orange-400' : ''
                    ]"
                    :title="player.hasAsterisk ? `${player.name} (non più in campionato)` : player.name"
                >
                    {{ player.name }}{{ player.hasAsterisk ? '*' : '' }}
                </span>
                <span class="w-8 text-center text-muted-foreground shrink-0">{{ player.team }}</span>
                <span class="w-6 text-right text-muted-foreground shrink-0">{{ player.cost }}</span>
            </div>
        </div>
    </div>
</template>
