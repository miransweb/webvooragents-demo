<?php

use App\Core\View;

/** @var string $container_slug */
/** @var list<string> $suggestions */
?>

<div class="max-w-5xl mx-auto px-6 py-10" x-data="searchFlow('<?= View::e($container_slug) ?>')">

    <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-2">Demo · Zoek live</p>
    <h1 class="font-editorial text-4xl md:text-5xl text-stone-900 mb-3">Zo zou een agent dit voor je doen.</h1>
    <p class="font-serif text-lg text-stone-700 max-w-2xl mb-8">
        Stel een vraag over <em><?= View::e($container_slug) ?></em>. AI bouwt op basis van de container in ±8 seconden een pagina die bij je vraag past.
    </p>

    <!-- Zoekveld -->
    <form @submit.prevent="search" class="mb-8">
        <div class="flex flex-col md:flex-row gap-3">
            <input type="text"
                   x-model="query"
                   placeholder="bv. eiken eettafels onder €1000"
                   class="flex-1 px-5 py-4 bg-white border border-stone-300 rounded-xl text-lg focus:outline-none focus:border-wood-500 focus:ring-2 focus:ring-wood-200 font-serif"
                   :disabled="isBusy">
            <button type="submit"
                    class="px-6 py-4 bg-wood-800 text-white rounded-xl hover:bg-wood-900 disabled:opacity-50 transition"
                    :disabled="submitDisabled">
                <span x-show="isReady">Zoek live</span>
                <span x-show="isBusy" x-cloak>Bezig…</span>
            </button>
        </div>
        <div class="flex flex-wrap gap-2 mt-3">
            <span class="text-xs text-stone-500 mr-2">Probeer:</span>
            <?php foreach ($suggestions as $suggestion): ?>
                <button type="button"
                        @click="useSuggestion('<?= View::e(addslashes($suggestion)) ?>')"
                        class="text-xs px-3 py-1 bg-white border border-stone-200 rounded-full text-stone-600 hover:border-wood-400 hover:text-wood-700"
                        :disabled="isBusy">
                    <?= View::e($suggestion) ?>
                </button>
            <?php endforeach; ?>
        </div>
    </form>

    <!-- Reasoning paneel -->
    <div x-show="isBusy" x-cloak
         class="mb-6 p-4 bg-stone-100 border border-stone-200 rounded-xl">
        <div class="flex items-center gap-2 mb-2">
            <span class="reasoning-active text-wood-700">●</span>
            <span class="text-xs uppercase tracking-wider text-stone-600">AI aan het denken</span>
        </div>
        <pre x-show="hasReasoning" x-text="reasoningText"
             class="text-sm text-stone-700 font-mono whitespace-pre-wrap m-0"></pre>
        <p x-show="noReasoning" class="text-sm text-stone-400 italic font-mono">Leest de container…</p>
    </div>

    <!-- Error -->
    <div x-show="isError" x-cloak class="mb-6 p-6 bg-amber-50 border border-amber-200 rounded-xl">
        <h3 class="font-serif text-lg text-amber-900 mb-2">Er ging iets mis</h3>
        <p class="text-sm text-amber-800" x-text="error"></p>
    </div>

    <!-- AI-gegenereerde pagina -->
    <div x-show="hasBlocks" x-cloak class="mt-8">
        <div class="mb-4 text-xs text-stone-500 uppercase tracking-wider flex items-center gap-2">
            <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/>
            </svg>
            Door AI gegenereerd uit de container
        </div>
        <!-- DOM wordt direct gevuld via document.getElementById in handleSSEEvent.
             x-html werkt niet in CSP build; $refs gaf timing-issues, ID is robuust. -->
        <div class="space-y-0" id="wva-search-results"></div>
    </div>

    <!-- Idle -->
    <div x-show="isIdle" class="mt-12 p-8 bg-white border border-dashed border-stone-300 rounded-2xl text-center">
        <p class="font-serif text-stone-600">Zodra je een vraag stelt, bouwt AI hier een op-maat-pagina uit de container.</p>
    </div>
</div>
