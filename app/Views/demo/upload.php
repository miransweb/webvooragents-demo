<?php use App\Core\View; ?>

<div class="max-w-3xl mx-auto px-6 py-12" x-data="uploadFlow">

    <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-2">Demo · Upload-flow</p>
    <h1 class="font-editorial text-4xl md:text-5xl text-stone-900 mb-4">
        Van Excel naar agent-leesbare container
    </h1>
    <p class="font-serif text-lg text-stone-700 max-w-2xl mb-10">
        Sleep de meegeleverde demo-Excel hieronder. AI normaliseert de rijen,
        schrijft een verhaal over de maker, bepaalt tone-voor-agents, en bouwt de volledige container —
        in één gebundelde call van ongeveer 10 seconden.
    </p>

    <!-- Idle state -->
    <div x-show="isIdle" class="space-y-6">
        <!-- Stap 1 — Verkopersblurb -->
        <div class="bg-white rounded-2xl border border-stone-200 p-6">
            <div class="flex items-baseline justify-between mb-3">
                <label for="seller-blurb" class="font-serif text-lg text-stone-900">
                    <span class="text-wood-600 mr-1">1.</span>
                    Vertel kort iets over jezelf
                </label>
                <span class="text-xs text-stone-500" x-text="blurbCounter"></span>
            </div>
            <p class="text-sm text-stone-500 mb-3">
                2–3 zinnen die de AI als bron gebruikt voor <code class="text-xs bg-stone-100 px-1.5 py-0.5 rounded">seller.md</code>.
                De AI mag <strong>niets</strong> verzinnen wat niet hier of in de Excel staat.
            </p>
            <textarea id="seller-blurb"
                      x-model="sellerBlurb"
                      rows="4"
                      maxlength="600"
                      class="w-full rounded-lg border border-stone-300 bg-stone-50 px-3 py-2 text-sm font-serif text-stone-800 leading-relaxed focus:outline-none focus:ring-2 focus:ring-wood-400 focus:border-wood-400 focus:bg-white"></textarea>
            <p x-show="blurbTooShort"
               class="text-xs text-amber-700 mt-2">
                Minimaal 30 tekens — anders heeft de AI te weinig context.
            </p>
        </div>

        <!-- Stap 2 — Excel drop -->
        <div>
            <p class="font-serif text-lg text-stone-900 mb-3">
                <span class="text-wood-600 mr-1">2.</span>
                Sleep je product-Excel
            </p>
            <div :class="dropZoneClass"
                 @dragover.prevent="setDragover"
                 @dragleave.prevent="clearDragover"
                 @drop.prevent="onDrop($event)">
                <label for="excel-file" class="cursor-pointer block">
                    <svg class="w-12 h-12 mx-auto text-wood-500 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M7 16a4 4 0 01-.88-7.903A5 5 0 1115.9 6L16 6a5 5 0 011 9.9M15 13l-3-3m0 0l-3 3m3-3v12"/>
                    </svg>
                    <p class="font-serif text-xl text-wood-800 mb-1">Kies of sleep het demo-Excel</p>
                    <p class="text-sm text-stone-500">Download <a href="<?= View::e($seed_excel_url) ?>" class="text-wood-700 underline" onclick="event.stopPropagation()">houtwerk-source.xlsx</a> als je het nog niet hebt</p>
                    <input id="excel-file" type="file" accept=".xlsx" class="hidden"
                           @change="onFileChange($event)">
                </label>
            </div>
        </div>

        <div class="text-xs text-stone-500 text-center">
            Whitelist beschermt de demo: alleen het meegeleverde Excel wordt geaccepteerd (SHA-256 check).
        </div>
    </div>

    <!-- Generating -->
    <div x-show="isProgressVisible" x-cloak class="space-y-6">
        <div class="bg-white rounded-2xl border border-stone-200 p-8">
            <h3 class="font-editorial text-2xl text-stone-900 mb-4">
                <span x-show="isUploading">Bestand ontvangen…</span>
                <span x-show="isGenerating">AI bouwt je container</span>
                <span x-show="isComplete">Klaar!</span>
            </h3>

            <ul class="space-y-3">
                <template x-for="s in stages" :key="s.key">
                    <li class="flex items-start gap-3">
                        <span :class="badgeClassFor(s.key)">
                            <!-- check als deze stap voltooid is -->
                            <svg x-show="isDone(s.key)"
                                 class="w-3 h-3" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd"/>
                            </svg>
                            <!-- spinner als deze stap actief is -->
                            <span x-show="isActive(s.key)" class="spinner-ring"></span>
                        </span>
                        <div class="flex-1 min-w-0">
                            <p :class="labelClassFor(s.key)" x-text="s.label"></p>
                            <!-- Substatus + indeterminate progressbar voor de actieve stap -->
                            <template x-if="isActive(s.key)">
                                <div class="mt-2 space-y-2 max-w-md">
                                    <div class="progress-indeterminate"></div>
                                    <p class="text-xs text-stone-500" x-text="substatusFor(s.key)"></p>
                                </div>
                            </template>
                        </div>
                    </li>
                </template>
            </ul>
        </div>

        <div x-show="isComplete" class="text-center">
            <p class="text-stone-700 mb-4">Container is klaar. We leiden je zo door naar de bestanden…</p>
        </div>
    </div>

    <!-- Error -->
    <div x-show="isError" x-cloak class="bg-amber-50 border border-amber-200 rounded-2xl p-6">
        <h3 class="font-serif text-xl text-amber-900 mb-2">Er ging iets mis</h3>
        <p class="text-sm text-amber-800" x-text="error"></p>
        <button @click="resetError" class="mt-4 px-4 py-2 bg-amber-700 text-white rounded-lg text-sm hover:bg-amber-800">
            Opnieuw proberen
        </button>
    </div>

</div>
