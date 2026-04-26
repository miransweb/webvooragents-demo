<?php

declare(strict_types=1);

namespace App\Services;

/**
 * Beheert demo-state-rot:
 * - Verwijdert demo-{hash} containers ouder dan TTL (zodat disk niet volloopt).
 * - Hersteld de seed seller.md naar een baseline na TTL (zodat een gewijzigde
 *   versie niet voor altijd voor andere bezoekers blijft staan).
 *
 * Wordt opportunistisch aangeroepen (page-load) — geen cron nodig op shared hosting.
 * Houdt eigen "laatste run"-timestamp bij om te voorkomen dat elke pageview een
 * recursive directory iterator afvuurt.
 */
final class ContainerJanitor
{
    private const SEED_SLUGS = ['houtwerk-amsterdam'];
    private const RUN_INTERVAL_SECONDS = 60;

    public function __construct(
        private readonly string $containersPath,
        /** Demo-* containers ouder dan dit worden verwijderd (seconden). */
        private readonly int $demoTtlSeconds = 60 * 60,
        /** Een gewijzigde seed seller.md wordt na dit interval teruggezet (seconden). */
        private readonly int $sellerRevertSeconds = 60 * 30,
    ) {
    }

    /**
     * Idempotent. Als laatste run < INTERVAL geleden was: stilletjes return.
     */
    public function sweepIfDue(): void
    {
        $stateFile = $this->containersPath . '/.janitor-last-run';
        $now = time();

        if (is_file($stateFile)) {
            $last = (int) trim((string) file_get_contents($stateFile));
            if ($last > 0 && ($now - $last) < self::RUN_INTERVAL_SECONDS) {
                return;
            }
        }

        @file_put_contents($stateFile, (string) $now);

        $this->sweepDemoContainers($now);
        $this->revertSeedSellerIfStale($now);
    }

    /**
     * Verwijder demo-{hash} containers die ouder zijn dan TTL.
     */
    private function sweepDemoContainers(int $now): void
    {
        if (!is_dir($this->containersPath)) {
            return;
        }

        $cutoff = $now - $this->demoTtlSeconds;
        $entries = @scandir($this->containersPath) ?: [];

        foreach ($entries as $entry) {
            if (!str_starts_with($entry, 'demo-')) {
                continue;
            }
            $dir = $this->containersPath . '/' . $entry;
            if (!is_dir($dir)) {
                continue;
            }

            // Check op manifest-mtime (stabieler dan dir mtime op sommige filesystems).
            $manifest = $dir . '/manifest.json';
            $mtime = is_file($manifest) ? (int) filemtime($manifest) : (int) filemtime($dir);
            if ($mtime > 0 && $mtime < $cutoff) {
                $this->removeDir($dir);
            }
        }
    }

    /**
     * Voor seed-containers: bewaar éénmalig een baseline, en herstel als de levende
     * versie afwijkt + ouder is dan revert-interval. Voorkomt dat één bezoeker permanent
     * adversarial seller-tekst plaatst voor alle volgende bezoekers.
     */
    private function revertSeedSellerIfStale(int $now): void
    {
        foreach (self::SEED_SLUGS as $slug) {
            $live = $this->containersPath . '/' . $slug . '/seller.md';
            $baseline = $this->containersPath . '/' . $slug . '/seller.md.baseline';

            if (!is_file($live)) {
                continue;
            }

            // Eerste keer: maak een baseline van de huidige (vertrouwde) versie.
            if (!is_file($baseline)) {
                @copy($live, $baseline);
                continue;
            }

            $liveHash = @hash_file('sha256', $live);
            $baseHash = @hash_file('sha256', $baseline);

            if ($liveHash === false || $baseHash === false || $liveHash === $baseHash) {
                continue; // ongewijzigd of onleesbaar
            }

            $age = $now - (int) filemtime($live);
            if ($age >= $this->sellerRevertSeconds) {
                // Atomic restore via tmp + rename.
                $tmp = $live . '.restore';
                if (@copy($baseline, $tmp)) {
                    @rename($tmp, $live);
                }
            }
        }
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($dir, \RecursiveDirectoryIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            if ($item->isDir()) {
                @rmdir($item->getPathname());
            } else {
                @unlink($item->getPathname());
            }
        }
        @rmdir($dir);
    }
}
