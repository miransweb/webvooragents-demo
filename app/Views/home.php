<?php /** @var string $title */ ?>

<section class="max-w-4xl mx-auto px-6 py-16 md:py-24">
    <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-6">Hypothese-demo · 2026</p>
    <h1 class="font-editorial text-5xl md:text-7xl leading-[1.05] text-stone-900 mb-8">
        Zo ziet het web eruit<br>
        als websites<br>
        <span class="italic text-wood-700">overbodig</span> worden.
    </h1>
    <p class="font-serif text-xl md:text-2xl text-stone-700 leading-relaxed max-w-2xl mb-6">
        Verkopers leveren alleen nog data aan. AI maakt er een container van die agents rechtstreeks kunnen uitlezen
        — en op aanvraag verpakken in een pagina voor mensen.
    </p>
    <p class="font-serif text-lg md:text-xl text-stone-500 leading-relaxed max-w-2xl mb-12">
        Steeds meer van ons werk en zoekgedrag verschuift naar agents. Het is dan logischer om het web direct
        geschikt te maken voor hen, dan iedere website telkens opnieuw te laten interpreteren.
        Het visuele blijft over voor één moment: wanneer een mens de eindbeslissing neemt.
    </p>

    <!-- Twee primaire bewijspunten: hoe data binnenkomt + hoe een agent eruit haalt -->
    <div class="grid md:grid-cols-2 gap-4 mb-4">
        <a href="/demo/upload"
           class="group p-6 bg-white rounded-2xl border border-stone-200 hover:border-wood-400 hover:shadow-lg transition-all">
            <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-2">Stap 1 — verkoper</p>
            <div class="font-serif text-2xl text-wood-800 mb-2">Upload-flow</div>
            <p class="text-sm text-stone-600 leading-relaxed">
                Zie hoe een Excel + 3 zinnen in ±30 seconden door AI worden omgezet naar een agent-leesbare container.
                Geen designer, geen CMS, geen sjabloon.
            </p>
            <span class="inline-block mt-4 text-sm text-wood-700 group-hover:underline">Demonstreer upload →</span>
        </a>

        <a href="/demo/search"
           class="group p-6 bg-white rounded-2xl border border-stone-200 hover:border-wood-400 hover:shadow-lg transition-all">
            <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-2">Stap 2 — bezoeker</p>
            <div class="font-serif text-2xl text-wood-800 mb-2">Zoek live</div>
            <p class="text-sm text-stone-600 leading-relaxed">
                Stel een vraag aan de container. AI bouwt het antwoord on-the-fly — andere vraag, andere pagina.
                Zo werkt een agent met een container.
            </p>
            <span class="inline-block mt-4 text-sm text-wood-700 group-hover:underline">Probeer zoek →</span>
        </a>
    </div>

    <!-- Bewijspunt 3: de data zelf, de werkelijke laag waar agents op opereren -->
    <a href="/preview"
       class="group block p-6 bg-stone-100 rounded-2xl border border-stone-200 hover:border-wood-400 hover:shadow-lg transition-all">
        <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-2">Onder de motorkap</p>
        <div class="font-serif text-2xl text-stone-900 mb-2">Bekijk de container</div>
        <p class="text-sm text-stone-600 leading-relaxed max-w-3xl">
            Dit is wat agents <em>werkelijk</em> lezen: <code class="text-xs bg-white px-1.5 py-0.5 rounded border border-stone-200">products.json</code>,
            <code class="text-xs bg-white px-1.5 py-0.5 rounded border border-stone-200">seller.md</code>,
            <code class="text-xs bg-white px-1.5 py-0.5 rounded border border-stone-200">agent.json</code>,
            <code class="text-xs bg-white px-1.5 py-0.5 rounded border border-stone-200">discovery.json</code>.
            Voor de demo ook gevisualiseerd als pagina — zodat je ziet dat dezelfde data ook nog "ouderwets" werkt
            voor wie geen agent gebruikt. Maar de pagina is bijzaak; de bestanden zijn de hoofdmoot.
        </p>
        <span class="inline-block mt-4 text-sm text-wood-700 group-hover:underline">Open container →</span>
    </a>

    <!-- Disclaimer / scope-toelichting -->
    <div class="mt-16 pt-8 border-t border-stone-200 max-w-3xl space-y-4 text-sm text-stone-500 leading-relaxed">
        <p>
            <strong class="text-stone-700">Voor deze demo</strong> is gekozen voor een webshop-achtige context (een meubelmaker),
            maar het concept is niet aan een niche gebonden. Hetzelfde container-model werkt voor zorgaanbieders, advocaten,
            cursussen, restaurants, bouwbedrijven — overal waar een aanbieder informatie heeft die een bezoeker moet kunnen
            vinden of afnemen. De bestanden veranderen, het principe niet.
        </p>
        <p>
            <strong class="text-stone-700">De foto's</strong> in deze demo zijn vooraf gecureerde stockbeelden van
            <a href="https://www.pexels.com" target="_blank" rel="noopener" class="text-wood-700 underline hover:text-wood-800">pexels.com</a>.
            In een echte implementatie hoort daar een aparte foto-upload bij die de aanbieder zelf invult — de upload-flow zou
            dan twee bestanden vragen: de Excel met data én een set eigen productfoto's. Voor de hypothese-demo voegt dat
            geen bewijswaarde toe, dus is die laag bewust achterwege gelaten.
        </p>
    </div>

</section>
