<script setup lang="ts">
import { ref, reactive, nextTick, computed } from 'vue'
import { Head } from '@inertiajs/vue3'
import { Button } from '@/components/ui/button'
import { Alert, AlertDescription } from '@/components/ui/alert'
import TeamTable from '@/components/TeamTable.vue'
import ExtractionForm from '@/components/ExtractionForm.vue'
import type { Player, Team } from '@/components/TeamTable.vue'

interface ParsedData {
    header: {
        title: string
        url: string
        note: string
    }
    teams: Team[]
}

const fileInput = ref<HTMLInputElement | null>(null)
const isUploading = ref(false)
const isExtracting = ref(false)
const error = ref<string | null>(null)
const parsedData = ref<ParsedData | null>(null)

const extractionCounts = reactive({
    P: 0,
    D: 2,
    C: 2,
    A: 1,
})

const extractedByTeam = ref<Map<string, Player[]>>(new Map())
const currentAnimatingTeam = ref<string | null>(null)
const flickeringIndices = ref<Map<string, number[]>>(new Map())
const teamRefs = ref<Map<string, HTMLElement>>(new Map())

const handleFileSelect = async (event: Event) => {
    const target = event.target as HTMLInputElement
    const file = target.files?.[0]

    if (!file) return

    isUploading.value = true
    error.value = null
    parsedData.value = null
    extractedByTeam.value = new Map()

    const formData = new FormData()
    formData.append('file', file)

    try {
        const response = await fetch('/upload', {
            method: 'POST',
            body: formData,
            headers: {
                'X-CSRF-TOKEN':
                    document
                        .querySelector('meta[name="csrf-token"]')
                        ?.getAttribute('content') || '',
                Accept: 'application/json',
            },
        })

        const result = await response.json()

        if (!response.ok || !result.success) {
            throw new Error(result.error || result.message || 'Errore nel caricamento del file')
        }

        parsedData.value = result.data
    } catch (e) {
        error.value = e instanceof Error ? e.message : 'Errore sconosciuto'
    } finally {
        isUploading.value = false
        if (target) {
            target.value = ''
        }
    }
}

const triggerFileInput = () => {
    fileInput.value?.click()
}

const sleep = (ms: number) => new Promise((resolve) => setTimeout(resolve, ms))

const extractPlayers = (team: Team, counts: typeof extractionCounts): Player[] => {
    const result: Player[] = []

    for (const role of ['P', 'D', 'C', 'A'] as const) {
        // Skip role if count is 0
        if (counts[role] === 0) {
            continue
        }

        const rolePlayers = team.players.filter((p) => p.role === role)
        const forced = rolePlayers.filter((p) => p.hasAsterisk)
        const available = rolePlayers.filter((p) => !p.hasAsterisk)

        // Shuffle available players
        const shuffled = [...available].sort(() => Math.random() - 0.5)

        // Take the requested count (if available)
        const randomPicks = shuffled.slice(0, counts[role])

        // Combine: random picks first, then forced (asterisk) players
        result.push(...randomPicks, ...forced)
    }

    return result
}

const animateExtraction = async (team: Team, extracted: Player[]) => {
    const teamName = team.name
    currentAnimatingTeam.value = teamName

    // Scroll team into view
    await nextTick()
    const teamElement = teamRefs.value.get(teamName)
    if (teamElement) {
        teamElement.scrollIntoView({ behavior: 'smooth', block: 'center' })
    }

    await sleep(300)

    // Create flickering effect on all players
    const allIndices = Array.from({ length: team.players.length }, (_, i) => i)

    for (let flicker = 0; flicker < 5; flicker++) {
        // Random subset of indices
        const randomSubset = allIndices
            .sort(() => Math.random() - 0.5)
            .slice(0, Math.floor(allIndices.length * 0.6))
        flickeringIndices.value.set(teamName, randomSubset)
        await sleep(100)
        flickeringIndices.value.set(teamName, [])
        await sleep(50)
    }

    // Now reveal extracted players one by one
    const currentExtracted: Player[] = []

    for (const player of extracted) {
        currentExtracted.push(player)
        extractedByTeam.value.set(teamName, [...currentExtracted])
        await sleep(200)
    }

    currentAnimatingTeam.value = null
}

const handleExtract = async (counts: typeof extractionCounts) => {
    if (!parsedData.value) return

    isExtracting.value = true
    extractedByTeam.value = new Map()
    flickeringIndices.value = new Map()

    try {
        for (const team of parsedData.value.teams) {
            const extracted = extractPlayers(team, counts)
            await animateExtraction(team, extracted)
            await sleep(500) // Pause between teams
        }
    } finally {
        isExtracting.value = false
    }
}

const getExtractedPlayers = (teamName: string): Player[] => {
    return extractedByTeam.value.get(teamName) || []
}

const getFlickeringIndices = (teamName: string): number[] => {
    return flickeringIndices.value.get(teamName) || []
}

const setTeamRef = (teamName: string, el: HTMLElement | null) => {
    if (el) {
        teamRefs.value.set(teamName, el)
    }
}

const showCopiedMessage = ref(false)

const recapText = computed(() => {
    if (!parsedData.value || extractedByTeam.value.size === 0) {
        return ''
    }

    const lines: string[] = []

    for (const team of parsedData.value.teams) {
        const extracted = extractedByTeam.value.get(team.name)
        if (!extracted || extracted.length === 0) {
            continue
        }

        lines.push(`*${team.name}*`)
        for (const player of extracted) {
            const asterisk = player.hasAsterisk ? '*' : ''
            lines.push(`${player.role} | ${asterisk}${player.name}${asterisk} | ${player.team} | ${player.cost}`)
        }
        lines.push('')
    }

    return lines.join('\n').trim()
})

const recapTextarea = ref<HTMLTextAreaElement | null>(null)

const copyRecap = () => {
    if (!recapText.value || !recapTextarea.value) return

    recapTextarea.value.select()
    recapTextarea.value.setSelectionRange(0, 99999)

    try {
        document.execCommand('copy')
        showCopiedMessage.value = true
        setTimeout(() => {
            showCopiedMessage.value = false
        }, 2000)
    } catch (err) {
        console.error('Failed to copy:', err)
    }

    window.getSelection()?.removeAllRanges()
}
</script>

<template>
    <Head title="Estrazioni Fantacalcio" />

    <div class="min-h-screen bg-background">
        <!-- Header -->
        <header class="border-b bg-card">
            <div class="container mx-auto px-4 py-6">
                <h1 class="text-3xl font-bold">Estrazioni Fantacalcio</h1>
                <p class="text-muted-foreground mt-2">
                    Carica il file XLSX delle rose per estrarre casualmente i
                    giocatori da ogni squadra.
                </p>
            </div>
        </header>

        <main class="container mx-auto px-4 py-8 space-y-8">
            <!-- Upload Section -->
            <section class="bg-card rounded-xl border shadow-sm p-6">
                <h2 class="font-semibold text-lg mb-4">Carica File Rose</h2>

                <input
                    ref="fileInput"
                    type="file"
                    accept=".xlsx,.xls"
                    class="hidden"
                    @change="handleFileSelect"
                />

                <div class="flex items-center gap-4">
                    <Button
                        :disabled="isUploading"
                        @click="triggerFileInput"
                    >
                        <span v-if="isUploading" class="flex items-center gap-2">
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
                            Caricamento...
                        </span>
                        <span v-else>Carica file</span>
                    </Button>

                    <span
                        v-if="parsedData"
                        class="text-sm text-green-600 dark:text-green-400"
                    >
                        File caricato: {{ parsedData.teams.length }} squadre trovate
                    </span>
                </div>

                <!-- Error Alert -->
                <Alert v-if="error" variant="destructive" class="mt-4">
                    <AlertDescription>{{ error }}</AlertDescription>
                </Alert>
            </section>

            <!-- Header Info -->
            <section
                v-if="parsedData"
                class="bg-card rounded-xl border shadow-sm p-6"
            >
                <h2 class="font-semibold text-lg mb-2">
                    {{ parsedData.header.title }}
                </h2>
                <p class="text-sm text-muted-foreground">
                    {{ parsedData.header.url }}
                </p>
                <p class="text-sm text-muted-foreground mt-1">
                    {{ parsedData.header.note }}
                </p>
            </section>

            <!-- Extraction Form -->
            <ExtractionForm
                v-if="parsedData"
                v-model:counts="extractionCounts"
                :disabled="!parsedData"
                :is-extracting="isExtracting"
                @extract="handleExtract"
            />

            <!-- Teams Grid -->
            <section v-if="parsedData" class="space-y-6">
                <h2 class="font-semibold text-xl">Squadre</h2>

                <div class="grid gap-6 md:grid-cols-2 xl:grid-cols-4">
                    <div
                        v-for="team in parsedData.teams"
                        :key="team.name"
                        :ref="(el) => setTeamRef(team.name, el as HTMLElement)"
                    >
                        <TeamTable
                            :team="team"
                            :extracted-players="getExtractedPlayers(team.name)"
                            :is-animating="currentAnimatingTeam === team.name"
                            :flickering-indices="getFlickeringIndices(team.name)"
                        />
                    </div>
                </div>
            </section>

            <!-- Legend -->
            <section v-if="parsedData && extractedByTeam.size > 0" class="bg-card rounded-xl border shadow-sm p-6">
                <h3 class="font-semibold mb-3">Legenda</h3>
                <div class="flex flex-wrap gap-4 text-sm">
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 rounded bg-violet-100 border-2 border-violet-400 dark:bg-violet-900/30 dark:border-violet-600" />
                        <span>Giocatore estratto</span>
                    </div>
                    <div class="flex items-center gap-2">
                        <div class="w-4 h-4 rounded bg-orange-100 border-2 border-orange-400 dark:bg-orange-900/30 dark:border-orange-600" />
                        <span>Giocatore forzato (non più in campionato)</span>
                    </div>
                </div>
            </section>

            <!-- WhatsApp Recap -->
            <section v-if="recapText" class="bg-card rounded-xl border shadow-sm p-6">
                <div class="flex items-center justify-between mb-3">
                    <h3 class="font-semibold">Riepilogo per WhatsApp</h3>
                    <span
                        v-if="showCopiedMessage"
                        class="text-sm text-green-600 dark:text-green-400 animate-pulse"
                    >
                        Copiato!
                    </span>
                </div>
                <p class="text-sm text-muted-foreground mb-3">
                    Clicca sul testo per copiarlo negli appunti
                </p>
                <textarea
                    ref="recapTextarea"
                    readonly
                    :value="recapText"
                    class="w-full h-64 p-4 rounded-md border border-input bg-background text-sm font-mono cursor-pointer hover:border-ring focus:outline-none focus:border-ring focus:ring-ring/50 focus:ring-[3px] transition-colors"
                    @click="copyRecap"
                />
            </section>
        </main>

        <!-- Footer -->
        <footer class="border-t bg-card mt-12">
            <div class="container mx-auto px-4 py-4 text-center text-sm text-muted-foreground">
                Estrazioni Fantacalcio - Strumento per estrazioni casuali
            </div>
        </footer>
    </div>
</template>
