/**
 * resourceBuilder — bouwt MCP-resource handlers per slug vanuit de container op disk.
 *
 * Resources:
 *   seller://info                — inhoud van seller.md (tekst)
 *   products://list              — array van producten (application/json)
 *   products://{id}              — één product (application/json)
 *   agent://config               — agent.json (tone, do/don't)
 *   discovery://keywords         — discovery.json
 *   manifest://info              — manifest.json
 */
export function buildResourceHandlers(slug, loader) {
    return {
        async list() {
            let productCount = 0;
            try {
                const products = await loader.readJsonFile(slug, 'products.json');
                productCount = Array.isArray(products.products) ? products.products.length : 0;
            } catch {
                // negeer — zonder producten nog steeds metadata-resources tonen
            }

            const baseResources = [
                {
                    uri: 'seller://info',
                    name: 'Seller info',
                    description: 'Verhaal over de verkoper (Markdown).',
                    mimeType: 'text/markdown',
                },
                {
                    uri: 'products://list',
                    name: 'Products — full catalog',
                    description: `Alle ${productCount} producten met prijzen, levertijden, categorieën.`,
                    mimeType: 'application/json',
                },
                {
                    uri: 'agent://config',
                    name: 'Agent configuration',
                    description: 'Tone, do/don\'t, aanbevolen vragen.',
                    mimeType: 'application/json',
                },
                {
                    uri: 'discovery://keywords',
                    name: 'Discovery metadata',
                    description: 'Keywords, categorieën, regio.',
                    mimeType: 'application/json',
                },
                {
                    uri: 'manifest://info',
                    name: 'Container manifest',
                    description: 'Metadata over deze container.',
                    mimeType: 'application/json',
                },
            ];

            return { resources: baseResources };
        },

        async read(uri) {
            if (uri === 'seller://info') {
                const text = await loader.readTextFile(slug, 'seller.md');
                return {
                    contents: [{ uri, mimeType: 'text/markdown', text }],
                };
            }

            if (uri === 'products://list') {
                const data = await loader.readJsonFile(slug, 'products.json');
                return {
                    contents: [
                        {
                            uri,
                            mimeType: 'application/json',
                            text: JSON.stringify(data, null, 2),
                        },
                    ],
                };
            }

            if (uri.startsWith('products://')) {
                const id = uri.slice('products://'.length);
                if (!/^[a-z0-9-]+$/.test(id)) {
                    throw new Error(`Ongeldige product id: ${id}`);
                }
                const data = await loader.readJsonFile(slug, 'products.json');
                const product = (data.products || []).find((p) => p.id === id);
                if (!product) {
                    throw new Error(`Product niet gevonden: ${id}`);
                }
                return {
                    contents: [
                        {
                            uri,
                            mimeType: 'application/json',
                            text: JSON.stringify(product, null, 2),
                        },
                    ],
                };
            }

            if (uri === 'agent://config') {
                const data = await loader.readJsonFile(slug, 'agent.json');
                return {
                    contents: [
                        {
                            uri,
                            mimeType: 'application/json',
                            text: JSON.stringify(data, null, 2),
                        },
                    ],
                };
            }

            if (uri === 'discovery://keywords') {
                const data = await loader.readJsonFile(slug, 'discovery.json');
                return {
                    contents: [
                        {
                            uri,
                            mimeType: 'application/json',
                            text: JSON.stringify(data, null, 2),
                        },
                    ],
                };
            }

            if (uri === 'manifest://info') {
                const data = await loader.readJsonFile(slug, 'manifest.json');
                return {
                    contents: [
                        {
                            uri,
                            mimeType: 'application/json',
                            text: JSON.stringify(data, null, 2),
                        },
                    ],
                };
            }

            throw new Error(`Onbekende resource URI: ${uri}`);
        },
    };
}
