import { promises as fs } from 'node:fs';
import path from 'node:path';

/**
 * containerLoader — leest containerbestanden met strikte path-traversal bescherming.
 *
 * Verdedigingslagen (in volgorde):
 *   1. Slug-allowlist: alleen /^[a-z0-9-]+$/
 *   2. path.resolve() tegen BASE
 *   3. startsWith check met trailing separator
 */
export class ContainerLoader {
    constructor(basePath) {
        this.basePath = path.resolve(basePath);
    }

    validateSlug(slug) {
        if (typeof slug !== 'string' || !/^[a-z0-9-]+$/.test(slug)) {
            throw new ValidationError(`Ongeldige slug: '${slug}'. Alleen a-z0-9- toegestaan.`);
        }
    }

    resolveContainerDir(slug) {
        this.validateSlug(slug);
        const resolved = path.resolve(this.basePath, slug);
        const expectedPrefix = this.basePath + path.sep;

        if (!resolved.startsWith(expectedPrefix) && resolved !== this.basePath) {
            throw new ValidationError(`Path traversal gedetecteerd voor slug: ${slug}`);
        }
        return resolved;
    }

    async readJsonFile(slug, filename) {
        const dir = this.resolveContainerDir(slug);
        const filePath = path.join(dir, filename);
        const raw = await this.readWithRetry(filePath);
        try {
            return JSON.parse(raw);
        } catch (e) {
            throw new Error(`Invalid JSON in ${filename}: ${e.message}`);
        }
    }

    async readTextFile(slug, filename) {
        const dir = this.resolveContainerDir(slug);
        const filePath = path.join(dir, filename);
        return await this.readWithRetry(filePath);
    }

    /**
     * Retry-one keer bij ENOENT/EAGAIN — dekt race met atomic tmp→rename.
     */
    async readWithRetry(filePath, attempt = 0) {
        try {
            return await fs.readFile(filePath, 'utf8');
        } catch (err) {
            if ((err.code === 'ENOENT' || err.code === 'EAGAIN') && attempt === 0) {
                await new Promise((r) => setTimeout(r, 50));
                return this.readWithRetry(filePath, attempt + 1);
            }
            if (err.code === 'ENOENT') {
                throw new NotFoundError(`Bestand niet gevonden: ${path.basename(filePath)}`);
            }
            throw err;
        }
    }

    async containerExists(slug) {
        try {
            const dir = this.resolveContainerDir(slug);
            const stat = await fs.stat(dir);
            return stat.isDirectory();
        } catch {
            return false;
        }
    }
}

export class ValidationError extends Error {
    constructor(message) {
        super(message);
        this.name = 'ValidationError';
        this.code = 400;
    }
}

export class NotFoundError extends Error {
    constructor(message) {
        super(message);
        this.name = 'NotFoundError';
        this.code = 404;
    }
}
