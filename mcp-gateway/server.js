import express from 'express';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { randomUUID } from 'node:crypto';
import { Server as McpServer } from '@modelcontextprotocol/sdk/server/index.js';
import { StreamableHTTPServerTransport } from '@modelcontextprotocol/sdk/server/streamableHttp.js';
import {
    ListResourcesRequestSchema,
    ReadResourceRequestSchema,
} from '@modelcontextprotocol/sdk/types.js';
import { ContainerLoader, ValidationError, NotFoundError } from './lib/containerLoader.js';
import { buildResourceHandlers } from './lib/resourceBuilder.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const PORT = Number(process.env.PORT ?? 3001);
const STORAGE_PATH = path.resolve(__dirname, '../storage/containers');

const loader = new ContainerLoader(STORAGE_PATH);
const sessions = new Map(); // key: `${slug}|${sessionId}` → { server, transport }

const app = express();
app.use(express.json({ limit: '1mb' }));

/**
 * CORS-headers voor Claude Desktop en ChatGPT MCP-connectors.
 */
app.use((req, res, next) => {
    res.setHeader('Access-Control-Allow-Origin', '*');
    res.setHeader('Access-Control-Allow-Methods', 'GET, POST, DELETE, OPTIONS');
    res.setHeader(
        'Access-Control-Allow-Headers',
        'Content-Type, mcp-session-id, Mcp-Session-Id'
    );
    res.setHeader('Access-Control-Expose-Headers', 'Mcp-Session-Id');
    if (req.method === 'OPTIONS') {
        res.sendStatus(204);
        return;
    }
    next();
});

app.get('/', (_req, res) => {
    res.json({
        service: 'webvooragents-mcp-gateway',
        endpoints: {
            'POST|GET|DELETE /mcp/:slug': 'MCP Streamable HTTP transport (slug-geroute, shared runtime)',
        },
        hint: 'Configureer dit als remote MCP server in Claude Desktop of ChatGPT connectors.',
    });
});

// Hoofdroute: alle HTTP-methoden op /mcp/:slug
app.all('/mcp/:slug', async (req, res) => {
    try {
        const { slug } = req.params;
        loader.validateSlug(slug);

        const exists = await loader.containerExists(slug);
        if (!exists) {
            res.status(404).json({ error: `Container niet gevonden: ${slug}` });
            return;
        }

        const sessionId = req.header('mcp-session-id');

        // Nieuwe sessie (POST zonder session-id)
        if (req.method === 'POST' && !sessionId) {
            const newSessionId = randomUUID();
            const { server, transport } = buildServerForSlug(slug, newSessionId);
            sessions.set(`${slug}|${newSessionId}`, { server, transport });
            await server.connect(transport);
            res.setHeader('Mcp-Session-Id', newSessionId);
            await transport.handleRequest(req, res, req.body);
            return;
        }

        if (!sessionId) {
            res.status(400).json({ error: 'Mcp-Session-Id header vereist voor deze methode.' });
            return;
        }

        const sessionKey = `${slug}|${sessionId}`;
        const entry = sessions.get(sessionKey);
        if (!entry) {
            res.status(404).json({ error: 'Sessie niet gevonden (verlopen?).' });
            return;
        }

        await entry.transport.handleRequest(req, res, req.body);

        // DELETE → cleanup
        if (req.method === 'DELETE') {
            sessions.delete(sessionKey);
            console.log(`[mcp] session closed: ${sessionKey}`);
        }
    } catch (err) {
        console.error('[mcp] error:', err);
        const status = err instanceof ValidationError ? 400 : err instanceof NotFoundError ? 404 : 500;
        res.status(status).json({ error: err.message });
    }
});

function buildServerForSlug(slug, sessionId) {
    const server = new McpServer(
        {
            name: `webvooragents-${slug}`,
            version: '0.1.0',
        },
        {
            capabilities: {
                resources: {},
            },
        }
    );

    const handlers = buildResourceHandlers(slug, loader);

    server.setRequestHandler(ListResourcesRequestSchema, async () => {
        return handlers.list();
    });

    server.setRequestHandler(ReadResourceRequestSchema, async (request) => {
        return handlers.read(request.params.uri);
    });

    const transport = new StreamableHTTPServerTransport({
        sessionIdGenerator: () => sessionId,
        onsessioninitialized: (id) => {
            console.log(`[mcp] session init: ${slug}|${id}`);
        },
        onsessionclosed: (id) => {
            console.log(`[mcp] session close: ${slug}|${id}`);
            sessions.delete(`${slug}|${id}`);
        },
    });

    return { server, transport };
}

app.use((err, _req, res, _next) => {
    console.error('[mcp] uncaught:', err);
    res.status(500).json({ error: 'Internal error' });
});

app.listen(PORT, () => {
    console.log(`[mcp] WebVoorAgents MCP-gateway luisterend op http://localhost:${PORT}`);
    console.log(`[mcp] Voorbeeld: http://localhost:${PORT}/mcp/houtwerk-amsterdam`);
    console.log(`[mcp] Storage: ${STORAGE_PATH}`);
});
