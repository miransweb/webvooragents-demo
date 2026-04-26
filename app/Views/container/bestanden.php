<?php

use App\Core\View;
use App\Services\Dto\Container;

/** @var Container $container */
/** @var list<array{name: string, size: int, relative: string}> $files */
?>

<div class="max-w-5xl mx-auto px-6 py-12">
    <p class="text-xs uppercase tracking-[0.2em] text-wood-500 mb-2">Container-bestanden</p>
    <h1 class="font-editorial text-4xl md:text-5xl text-stone-900 mb-3"><?= View::e($container->name) ?></h1>
    <p class="font-serif text-stone-600 max-w-2xl mb-10">
        Dit is de volledige inhoud van de container. <strong>Niets hiervan wordt gerenderd als website</strong> —
        alles is data die agents rechtstreeks uitlezen. Klik een bestand aan om de inhoud te zien.
    </p>

    <div class="bg-white rounded-xl border border-stone-200 divide-y divide-stone-100" x-data="{ open: null }">
        <?php foreach ($files as $file): ?>
            <details class="group">
                <summary class="flex items-center justify-between px-5 py-4 cursor-pointer hover:bg-stone-50 list-none">
                    <div class="flex items-center gap-3">
                        <span class="text-wood-700">
                            <?php if (str_ends_with($file['relative'], '.json')): ?>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7v10M12 7v10M16 7v10M4 21h16a1 1 0 001-1V4a1 1 0 00-1-1H4a1 1 0 00-1 1v16a1 1 0 001 1z"/></svg>
                            <?php elseif (str_ends_with($file['relative'], '.md') || str_ends_with($file['relative'], '.txt')): ?>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                            <?php else: ?>
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                            <?php endif; ?>
                        </span>
                        <span class="font-mono text-sm text-stone-700"><?= View::e($file['relative']) ?></span>
                    </div>
                    <div class="flex items-center gap-3 text-xs text-stone-500">
                        <span><?= number_format($file['size']) ?> bytes</span>
                        <a href="/c/<?= View::e($container->slug) ?>/file/<?= View::e($file['relative']) ?>"
                           class="text-wood-700 hover:underline"
                           onclick="event.stopPropagation()">download raw →</a>
                    </div>
                </summary>
                <div class="px-5 pb-5 pt-1 border-t border-stone-100 bg-stone-50">
                    <iframe src="/c/<?= View::e($container->slug) ?>/file/<?= View::e($file['relative']) ?>"
                            class="w-full min-h-[300px] max-h-[500px] bg-white rounded border border-stone-200"
                            sandbox="allow-same-origin"></iframe>
                </div>
            </details>
        <?php endforeach; ?>
    </div>

    <p class="text-xs text-stone-400 mt-6">
        Niets hiervan wordt door de browser gerenderd als pagina — agents lezen deze bestanden rechtstreeks
        en gebruiken ze als gestructureerde bron.
    </p>

    <div class="mt-8">
        <a href="/c/<?= View::e($container->slug) ?>" class="text-sm text-wood-700 hover:underline">← terug naar Houtwerk</a>
    </div>
</div>
