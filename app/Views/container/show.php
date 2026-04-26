<?php

use App\Core\View;
use App\Services\Dto\Container;
use App\Services\Dto\Product;

/** @var Container $container */

// Raw seller.md (incl. frontmatter) zodat de "Bron"-toggle de echte file-content toont.
$sellerSourcePath = $container->basePath . '/seller.md';
$sellerSource = is_file($sellerSourcePath) ? (string) file_get_contents($sellerSourcePath) : '';

$sellerData = [
    'slug' => $container->slug,
    'source' => $sellerSource,
    'blurb' => $container->originalBlurb(),
];
?>

<div class="max-w-6xl mx-auto px-6 py-12">

    <?php if (!empty($preview_mode)): ?>
    <!-- Preview-banner: tekst uit jouw upload, foto's uit de seed -->
    <div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-900 flex items-start gap-2">
        <svg class="w-4 h-4 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>
        </svg>
        <span>
            Je kijkt naar de <strong>laatst geüploade demo-container</strong> (<code class="font-mono text-xs"><?= View::e($container->slug) ?></code>).
            Tekst-bestanden komen uit jouw upload; foto's uit de vooraf gecureerde seed.
        </span>
    </div>
    <?php endif; ?>

    <!-- Framing-banner: deze pagina is een courtesy-rendering, geen designdoel -->
    <div class="mb-8 p-4 bg-wood-50 border border-wood-200 rounded-xl flex flex-col md:flex-row md:items-center gap-3">
        <div class="flex items-start gap-3 flex-1">
            <svg class="w-5 h-5 text-wood-700 mt-0.5 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
            </svg>
            <p class="text-sm text-wood-900 leading-relaxed">
                <strong>Dit is een visualisatie voor mensen.</strong> Agents lezen de
                <a href="/c/<?= View::e($container->slug) ?>/bestanden" class="underline hover:text-wood-700">
                    onderliggende bestanden</a> rechtstreeks — daar gaat de hypothese over.
                Deze pagina toont alleen dat dezelfde container óók nog "ouderwets" werkt voor wie geen agent gebruikt.
            </p>
        </div>
        <a href="/c/<?= View::e($container->slug) ?>/bestanden"
           class="shrink-0 px-3 py-1.5 bg-wood-800 text-white text-xs font-medium rounded-lg hover:bg-wood-900 inline-flex items-center gap-1.5">
            Bekijk de bestanden
            <svg class="w-3 h-3" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/>
            </svg>
        </a>
    </div>

    <!-- Meta strip -->
    <div class="flex flex-wrap items-center justify-between gap-4 mb-10 pb-6 border-b border-stone-200">
        <div>
            <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-1">Container · <?= View::e($container->slug) ?></p>
            <h1 class="font-editorial text-5xl md:text-6xl text-stone-900"><?= View::e($container->name) ?></h1>
            <p class="text-sm text-stone-500 mt-2"><?= View::e($container->seller->location) ?></p>
        </div>
        <div class="flex flex-col items-end gap-2 text-right">
            <span class="text-xs text-stone-400">Versie <?= View::e($container->containerVersion) ?></span>
        </div>
    </div>

    <!-- Seller story — Alpine component met "Toon bron" + "Genereer opnieuw" voor demo-bewijs -->
    <section class="grid md:grid-cols-5 gap-10 mb-16"
             x-data='sellerSection(<?= htmlspecialchars(json_encode($sellerData, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), ENT_QUOTES, 'UTF-8') ?>)'>
        <div class="md:col-span-2">
            <div class="aspect-[3/4] bg-wood-grain rounded-2xl border border-wood-200 overflow-hidden">
                <img src="<?= View::e($container->assetUrl('assets/hero.jpg')) ?>"
                     alt="Werkplaats van <?= View::e($container->name) ?>"
                     class="w-full h-full object-cover" loading="lazy">
            </div>
        </div>

        <div class="md:col-span-3">
            <!-- Header met badge + view-toggle + regenerate-knop -->
            <div class="flex flex-wrap items-center justify-between gap-3 mb-4 pb-3 border-b border-stone-200">
                <div class="flex items-center gap-2 text-xs">
                    <span class="inline-flex items-center gap-1.5 px-2 py-1 bg-wood-50 border border-wood-200 rounded-full text-wood-700">
                        <span :class="dotClass"></span>
                        <span x-show="notStreaming">live uit</span>
                        <span x-show="isStreaming" x-cloak class="reasoning-active">streaming naar</span>
                        <a :href="sellerMdHref" target="_blank"
                           class="font-mono text-wood-800 hover:underline">seller.md</a>
                    </span>
                </div>
                <div class="flex items-center gap-2 text-xs">
                    <div class="inline-flex rounded-lg bg-stone-100 p-0.5">
                        <button @click="setRenderedView" :class="renderedTabClass">Gerenderd</button>
                        <button @click="setSourceView"   :class="sourceTabClass">Bron</button>
                    </div>
                    <button @click="toggleRegenerate"
                            :disabled="isStreaming"
                            class="px-3 py-1 rounded-lg bg-wood-700 text-white hover:bg-wood-800 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-1.5">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>
                        </svg>
                        Genereer opnieuw
                    </button>
                </div>
            </div>

            <!-- Regenerate-paneel: blurb-input + start-knop -->
            <div x-show="showRegenerate" x-cloak x-transition
                 class="mb-4 p-4 bg-stone-50 border border-stone-200 rounded-xl">
                <p class="text-xs text-stone-600 mb-2">
                    De AI gebruikt deze blurb + de productdata als enige bronnen.
                    Pas hem aan om een ander verhaal te krijgen — feiten blijven herleidbaar.
                </p>
                <textarea x-model="blurb" rows="4" maxlength="2000"
                          :disabled="isStreaming"
                          class="w-full rounded-lg border border-stone-300 bg-white px-3 py-2 text-sm font-serif text-stone-800 leading-relaxed focus:outline-none focus:ring-2 focus:ring-wood-400 focus:border-wood-400"></textarea>
                <div class="flex items-center justify-between mt-2">
                    <span class="text-xs text-stone-500" x-text="blurbCounter"></span>
                    <button @click="regenerate"
                            :disabled="regenerateDisabled"
                            class="px-4 py-1.5 rounded-lg bg-wood-800 text-white text-xs font-medium hover:bg-wood-900 disabled:opacity-50 disabled:cursor-not-allowed inline-flex items-center gap-2">
                        <span x-show="notStreaming">Stream nieuwe seller.md</span>
                        <span x-show="isStreaming" x-cloak class="inline-flex items-center gap-2">
                            <span class="spinner-ring"></span> Streaming…
                        </span>
                    </button>
                </div>
                <p x-show="hasError" x-cloak class="mt-2 text-xs text-amber-700" x-text="error"></p>
            </div>

            <!-- Gerenderd: start met server-side Parsedown-output. Bij regenerate wordt
                 de inhoud direct via getElementById vervangen (x-html werkt niet in CSP build). -->
            <div x-show="isRendered"
                 id="wva-seller-rendered"
                 class="prose-editorial font-serif text-lg text-stone-700 leading-relaxed space-y-4">
                <?php
                    $bodyMd = $container->seller->bodyMarkdown;
                    echo (new \Parsedown())->setSafeMode(true)->text($bodyMd);
                ?>
            </div>

            <!-- Bron: raw markdown met frontmatter, monospace, met blinking cursor tijdens streaming -->
            <div x-show="isSource" x-cloak
                 class="markdown-source rounded-xl border border-stone-200 bg-stone-900 text-stone-100 p-4 max-h-[520px] overflow-auto">
                <pre class="text-xs leading-relaxed whitespace-pre-wrap"><span x-text="source"></span><span x-show="isStreaming" x-cloak class="cursor-blink">▍</span></pre>
            </div>
        </div>
    </section>

    <!-- Categories + producten -->
    <?php foreach ($container->categories() as $cat): ?>
        <?php $items = $container->productsByCategory($cat); ?>
        <section class="mb-16">
            <div class="flex items-end justify-between mb-6">
                <h2 class="font-editorial text-3xl text-stone-900"><?= View::e(ucfirst($cat)) ?></h2>
                <span class="text-sm text-stone-500"><?= count($items) ?> items</span>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-6">
                <?php foreach ($items as $product): /** @var Product $product */ ?>
                    <article class="group bg-white rounded-2xl border border-stone-200 overflow-hidden hover:shadow-lg hover:border-wood-400 transition-all">
                        <div class="aspect-[4/3] overflow-hidden bg-wood-50">
                            <img src="<?= View::e($container->productImageUrl($product)) ?>"
                                 alt="<?= View::e($product->name) ?>"
                                 class="w-full h-full object-cover transition-transform duration-500 group-hover:scale-[1.03]"
                                 loading="lazy">
                        </div>
                        <div class="p-5">
                            <div class="flex items-baseline justify-between gap-2 mb-1">
                                <h3 class="font-serif text-xl text-stone-900"><?= View::e($product->name) ?></h3>
                                <span class="font-medium text-wood-800 whitespace-nowrap"><?= View::e($product->formattedPrice()) ?></span>
                            </div>
                            <p class="text-sm text-stone-500 mb-3"><?= View::e($product->material) ?></p>
                            <p class="text-sm text-stone-700 leading-relaxed mb-3"><?= View::e($product->description) ?></p>
                            <div class="flex items-center justify-between text-xs text-stone-500">
                                <span><?= View::e($product->dimensions ?? '') ?></span>
                                <span class="<?= $product->inStock ? 'text-wood-700' : 'text-amber-700' ?>">
                                    <?= View::e($product->leadTimeLabel()) ?>
                                </span>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        </section>
    <?php endforeach; ?>

    <!-- Live-zoek-cta -->
    <section class="mt-16 p-8 bg-wood-50 rounded-2xl border border-wood-200">
        <h3 class="font-editorial text-2xl text-wood-900 mb-3">Stel zelf een vraag aan deze container</h3>
        <p class="text-stone-700 mb-4 max-w-2xl">
            AI bouwt op aanvraag een visuele pagina rond je vraag — uit dezelfde data die hierboven statisch staat.
            Probeer bijvoorbeeld <em>"welke eettafels heb je onder €1000?"</em>
        </p>
        <a href="/demo/search?container=<?= View::e($container->slug) ?>"
           class="inline-block px-4 py-2 bg-wood-800 text-white rounded-lg text-sm hover:bg-wood-900 transition">
            Of probeer de demo-zoekervaring →
        </a>
    </section>
</div>
