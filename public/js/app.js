/**
 * WebVoorAgents — Alpine.js components.
 * Geschreven voor de @alpinejs/csp build: directives bevatten ALLEEN property/getter-
 * referenties of methode-aanroepen — geen inline expressies, ternaries of template
 * literals (anders weigert de browser ze zonder 'unsafe-eval').
 */

document.addEventListener('alpine:init', () => {

    /* ------------------------------------------------------------------
     *  uploadFlow — drop-zone + 3-stappen progress + redirect bij complete
     * ------------------------------------------------------------------ */
    Alpine.data('uploadFlow', () => ({
        stage: 'idle',
        dragover: false,
        sellerBlurb: 'Kleine meubelmakerij in Amsterdam-Oost, Houtwerk Amsterdam. Werkt sinds 2009 met Frans eiken, walnoot en esdoorn op maat — geen plaatmateriaal, geen MDF. Levertijden van 2 tot 10 weken, alles op afspraak in de werkplaats.',
        // Keys MOETEN matchen met de stage-events uit UploadDemoController + ContainerGenerator.
        stages: [
            { key: 'parsing', label: 'Excel uitlezen' },
            { key: 'generating', label: 'AI bouwt de container' },
            { key: 'writing', label: 'Container wegschrijven' },
        ],
        substatuses: {
            parsing: 'Headers en rijen valideren — duurt minder dan een seconde.',
            generating: 'Eén gebundelde Claude-call: producten normaliseren, seller-verhaal schrijven, agent-config bepalen, discovery-keywords. Duurt 20–60 seconden.',
            writing: 'Atomic rename naar finale container-map.',
        },
        currentStage: null,
        error: null,
        resultSlug: null,

        // ---- Getters voor template-condities (CSP-veilig: één property reference)
        get isIdle()             { return this.stage === 'idle'; },
        get isUploading()        { return this.stage === 'uploading'; },
        get isGenerating()       { return this.stage === 'generating'; },
        get isComplete()         { return this.stage === 'complete'; },
        get isError()            { return this.stage === 'error'; },
        get isProgressVisible()  { return ['uploading', 'generating', 'complete'].includes(this.stage); },
        get blurbTooShort()      { return this.sellerBlurb.trim().length < 30; },
        get blurbCounter()       { return this.sellerBlurb.length + '/600'; },
        get dropZoneClass() {
            return this.dragover
                ? 'border-2 border-dashed rounded-2xl p-12 text-center transition-colors border-wood-700 bg-wood-100'
                : 'border-2 border-dashed rounded-2xl p-12 text-center transition-colors border-wood-300 bg-wood-50';
        },

        // ---- Methods voor checklist (worden aangeroepen vanuit template met s.key)
        isActive(key) {
            return this.currentStage === key && this.stage !== 'complete';
        },
        isDone(key) {
            if (this.stage === 'complete') return true;
            const cur = this.stages.findIndex((x) => x.key === this.currentStage);
            const me = this.stages.findIndex((x) => x.key === key);
            return cur >= 0 && me >= 0 && me < cur;
        },
        substatusFor(key) {
            return this.substatuses[key] || '';
        },
        badgeClassFor(key) {
            const active = this.isActive(key) || this.isDone(key);
            return active
                ? 'mt-0.5 w-5 h-5 rounded-full flex items-center justify-center shrink-0 bg-wood-700 text-white'
                : 'mt-0.5 w-5 h-5 rounded-full flex items-center justify-center shrink-0 bg-stone-200 text-stone-500';
        },
        labelClassFor(key) {
            const active = this.isActive(key) || this.isDone(key);
            return active
                ? 'text-sm font-serif text-stone-900 font-medium'
                : 'text-sm font-serif text-stone-500';
        },

        // ---- Event-handlers (vervangen multi-statement inline @click etc.)
        setDragover()    { this.dragover = true; },
        clearDragover()  { this.dragover = false; },
        onDrop(event) {
            this.dragover = false;
            this.startUpload(event.dataTransfer.files[0]);
        },
        onFileChange(event) {
            this.startUpload(event.target.files[0]);
        },
        resetError() {
            this.stage = 'idle';
            this.error = null;
        },

        async startUpload(file) {
            if (!file) return;
            if (!file.name.toLowerCase().endsWith('.xlsx')) {
                this.error = 'Alleen .xlsx-bestanden worden geaccepteerd.';
                this.stage = 'error';
                return;
            }
            if (this.sellerBlurb.trim().length < 30) {
                this.error = 'Vul eerst de blurb over jezelf in (minimaal 30 tekens).';
                this.stage = 'error';
                return;
            }

            this.stage = 'uploading';
            this.error = null;
            const formData = new FormData();
            formData.append('excel', file);
            formData.append('seller_blurb', this.sellerBlurb.trim());

            // Optimistische progress: shared hosting / Apache mod_deflate buffert SSE-events
            // tijdens de blocking Claude-call (~60s). De echte stage-events komen pas aan
            // het eind van de respons. Hieronder simuleren we de stappen vooruit zodat de
            // gebruiker visuele voortgang ziet. Echte SSE-events override deze fake stages.
            this.stage = 'generating';
            this.currentStage = 'parsing';
            const fakeToGenerating = setTimeout(() => {
                if (this.currentStage === 'parsing') {
                    this.currentStage = 'generating';
                }
            }, 800);

            try {
                const response = await fetch('/demo/upload/process', {
                    method: 'POST',
                    body: formData,
                });

                if (!response.body) {
                    throw new Error('Browser ondersteunt streaming niet');
                }

                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;

                    buffer += decoder.decode(value, { stream: true });
                    const events = buffer.split('\n\n');
                    buffer = events.pop() || '';

                    for (const event of events) {
                        this.handleSSEEvent(event);
                    }
                }

                if (this.resultSlug) {
                    // Korte pauze zodat de "Klaar!" UI zichtbaar is voordat we doorlinken.
                    await new Promise((r) => setTimeout(r, 1500));
                    window.location.href = '/c/' + this.resultSlug + '/bestanden';
                }
            } catch (e) {
                this.error = e.message || 'Upload mislukt';
                this.stage = 'error';
            } finally {
                clearTimeout(fakeToGenerating);
            }
        },

        handleSSEEvent(raw) {
            const lines = raw.split('\n');
            let eventName = 'message';
            let data = '';
            for (const line of lines) {
                if (line.startsWith('event:')) eventName = line.slice(6).trim();
                if (line.startsWith('data:')) data += line.slice(5).trim();
            }
            if (!data) return;

            try {
                const payload = JSON.parse(data);
                if (eventName === 'stage') {
                    const known = this.stages.some((s) => s.key === payload.stage);
                    if (known) {
                        this.currentStage = payload.stage;
                    }
                    if (payload.stage === 'complete') {
                        this.stage = 'complete';
                        if (payload.slug) this.resultSlug = payload.slug;
                    } else if (this.stage !== 'complete') {
                        this.stage = 'generating';
                    }
                } else if (eventName === 'complete') {
                    this.stage = 'complete';
                    this.resultSlug = payload.slug;
                } else if (eventName === 'error') {
                    this.error = payload.message;
                    this.stage = 'error';
                }
            } catch {
                // negeer malformed events silently — stream gaat door
            }
        },
    }));

    /* ------------------------------------------------------------------
     *  sellerSection — gerenderd vs raw seller.md, met live regenerate
     * ------------------------------------------------------------------ */
    Alpine.data('sellerSection', (initial) => ({
        slug: initial.slug,
        source: initial.source || '',
        blurb: initial.blurb || '',
        view: 'rendered',
        showRegenerate: false,
        streaming: false,
        error: null,
        renderedHtml: '',

        // ---- Getters
        get notStreaming()   { return !this.streaming; },
        get isStreaming()    { return this.streaming; },
        get hasError()       { return this.error !== null && this.error !== ''; },
        get hasRendered()    { return this.renderedHtml !== ''; },
        get hasNoRendered()  { return this.renderedHtml === ''; },
        get isRendered()     { return this.view === 'rendered'; },
        get isSource()       { return this.view === 'source'; },
        get regenerateDisabled() {
            return this.streaming || this.blurb.trim().length < 30;
        },
        get blurbCounter() {
            return this.blurb.length + '/2000 · minimaal 30';
        },
        get dotClass() {
            return this.streaming
                ? 'w-1.5 h-1.5 rounded-full bg-wood-600 reasoning-active'
                : 'w-1.5 h-1.5 rounded-full bg-wood-600';
        },
        get renderedTabClass() {
            return this.view === 'rendered'
                ? 'px-3 py-1 rounded-md font-medium transition bg-white shadow-sm text-stone-900'
                : 'px-3 py-1 rounded-md font-medium transition text-stone-500';
        },
        get sourceTabClass() {
            return this.view === 'source'
                ? 'px-3 py-1 rounded-md font-medium transition bg-white shadow-sm text-stone-900'
                : 'px-3 py-1 rounded-md font-medium transition text-stone-500';
        },
        get sellerMdHref() {
            return '/c/' + this.slug + '/file/seller.md';
        },

        // ---- Event-handlers (vervangen inline assignments)
        setRenderedView()  { this.view = 'rendered'; },
        setSourceView()    { this.view = 'source'; },
        toggleRegenerate() { this.showRegenerate = !this.showRegenerate; },

        async regenerate() {
            if (this.streaming) return;
            if (this.blurb.trim().length < 30) return;

            this.streaming = true;
            this.error = null;
            this.source = '';
            this.renderedHtml = '';
            this.view = 'source';

            try {
                const resp = await fetch('/c/' + this.slug + '/seller/regenerate', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ blurb: this.blurb.trim() }),
                });
                if (!resp.body) throw new Error('Browser ondersteunt streaming niet');

                const reader = resp.body.getReader();
                const decoder = new TextDecoder();
                let buf = '';

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;
                    buf += decoder.decode(value, { stream: true });
                    const events = buf.split('\n\n');
                    buf = events.pop() || '';
                    for (const ev of events) this.handleSSE(ev);
                }
            } catch (e) {
                this.error = e.message || 'Streamen mislukt';
            } finally {
                this.streaming = false;
                if (this.source.trim() !== '') {
                    const fresh = this.renderMarkdown(this.stripFrontmatter(this.source));
                    this.renderedHtml = fresh;
                    // x-html werkt niet in CSP build — vervang DOM-content direct.
                    // Inhoud komt uit onze eigen renderMarkdown waar escape() op alle text is toegepast.
                    const target = document.getElementById('wva-seller-rendered');
                    if (target) target.innerHTML = fresh;
                    this.view = 'rendered';
                }
            }
        },

        handleSSE(raw) {
            const lines = raw.split('\n');
            let event = 'message';
            let data = '';
            for (const l of lines) {
                if (l.startsWith('event:')) event = l.slice(6).trim();
                if (l.startsWith('data:')) data += l.slice(5).trim();
            }
            if (!data) return;
            try {
                const payload = JSON.parse(data);
                if (event === 'chunk' && typeof payload.text === 'string') {
                    this.source += payload.text;
                } else if (event === 'error') {
                    this.error = payload.message || 'Onbekende fout';
                }
            } catch {
                // negeer malformed
            }
        },

        stripFrontmatter(md) {
            const m = md.match(/^---\n([\s\S]*?)\n---\n([\s\S]*)$/);
            return m ? m[2] : md;
        },

        // Lichtgewicht markdown→HTML (h1-3, paragrafen, lijst, em/strong, code).
        renderMarkdown(md) {
            const escape = (s) => s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            const lines = md.split('\n');
            const out = [];
            let inList = false;
            const closeList = () => { if (inList) { out.push('</ul>'); inList = false; } };
            const inline = (s) => escape(s)
                .replace(/`([^`]+)`/g, '<code class="bg-stone-100 px-1 py-0.5 rounded text-sm">$1</code>')
                .replace(/\*\*([^*]+)\*\*/g, '<strong>$1</strong>')
                .replace(/\*([^*]+)\*/g, '<em>$1</em>');
            for (const line of lines) {
                if (/^### /.test(line)) { closeList(); out.push('<h3 class="font-serif text-xl text-stone-900 mt-6 mb-2">' + inline(line.slice(4)) + '</h3>'); }
                else if (/^## /.test(line)) { closeList(); out.push('<h2 class="font-editorial text-2xl text-stone-900 mt-8 mb-3">' + inline(line.slice(3)) + '</h2>'); }
                else if (/^# /.test(line))  { closeList(); out.push('<h1 class="font-editorial text-3xl text-stone-900 mb-4">' + inline(line.slice(2)) + '</h1>'); }
                else if (/^- /.test(line))  { if (!inList) { out.push('<ul class="list-disc pl-5 space-y-1">'); inList = true; } out.push('<li>' + inline(line.slice(2)) + '</li>'); }
                else if (line.trim() === '') { closeList(); }
                else { closeList(); out.push('<p>' + inline(line) + '</p>'); }
            }
            closeList();
            return out.join('\n');
        },
    }));

    /* ------------------------------------------------------------------
     *  searchFlow — query → SSE-stream → block-tree
     * ------------------------------------------------------------------ */
    Alpine.data('searchFlow', (containerSlug) => ({
        slug: containerSlug,
        query: '',
        state: 'idle', // idle, searching, rendering, done, error
        reasoning: [],
        reasoningText: '', // expliciet bijgehouden — getter op .join() triggert niet betrouwbaar in CSP build
        blocks: [],
        error: null,

        // ---- Getters
        get isIdle()       { return this.state === 'idle'; },
        get isError()      { return this.state === 'error'; },
        get isBusy()       { return this.state === 'searching' || this.state === 'rendering'; },
        get isReady()      { return this.state === 'idle' || this.state === 'done' || this.state === 'error'; },
        get hasBlocks()    { return this.blocks.length > 0; },
        get noReasoning()  { return this.reasoning.length === 0; },
        get hasReasoning() { return this.reasoning.length > 0; },
        get submitDisabled() { return this.isBusy || !this.query.trim(); },
        // Note: x-html werkt NIET in @alpinejs/csp; we updaten de results-container
        // direct via $refs in handleSSEEvent (zie hieronder).

        // ---- Methods
        useSuggestion(text) {
            this.query = text;
            this.search();
        },

        async search() {
            if (!this.query.trim()) return;

            this.state = 'searching';
            this.reasoning = [];
            this.reasoningText = '';
            this.blocks = [];
            this.error = null;
            // Reset de results-container. De inhoud die later gestreamd wordt komt
            // exclusief uit onze eigen Component renderers (server-side via htmlspecialchars),
            // niet rauw uit Claude — de schemas zijn typed en de props worden ge-escaped.
            this.clearResultsDom();

            try {
                const response = await fetch('/demo/search/stream', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        container: this.slug,
                        query: this.query,
                    }),
                });

                if (!response.body) throw new Error('Browser ondersteunt streaming niet');

                const reader = response.body.getReader();
                const decoder = new TextDecoder();
                let buffer = '';

                while (true) {
                    const { value, done } = await reader.read();
                    if (done) break;

                    buffer += decoder.decode(value, { stream: true });
                    const events = buffer.split('\n\n');
                    buffer = events.pop() || '';

                    for (const event of events) {
                        this.handleSSEEvent(event);
                    }
                }

                this.state = 'done';
            } catch (e) {
                this.error = e.message;
                this.state = 'error';
            }
        },

        // Directe DOM-mutaties op de results-container (x-html niet beschikbaar in
        // CSP build). Het toegevoegde fragment komt uit onze eigen Component renderers
        // (server-side, props ge-escaped via htmlspecialchars), niet rauw uit Claude.
        clearResultsDom() {
            const el = document.getElementById('wva-search-results');
            if (el) el.replaceChildren();
        },
        appendBlockDom(htmlChunk) {
            const el = document.getElementById('wva-search-results');
            if (el) el.insertAdjacentHTML('beforeend', htmlChunk);
        },

        handleSSEEvent(raw) {
            const lines = raw.split('\n');
            let eventName = 'message';
            let data = '';
            for (const line of lines) {
                if (line.startsWith('event:')) eventName = line.slice(6).trim();
                if (line.startsWith('data:')) data += line.slice(5).trim();
            }
            if (!data) return;

            try {
                const payload = JSON.parse(data);
                if (eventName === 'reasoning') {
                    this.reasoning.push(payload.text);
                    // Expliciete property-update — gegarandeerd reactief in CSP build.
                    this.reasoningText = this.reasoning.join('\n');
                } else if (eventName === 'html') {
                    this.blocks.push(payload.html);
                    this.appendBlockDom(payload.html);
                    this.state = 'rendering';
                } else if (eventName === 'error') {
                    this.error = payload.message;
                    this.state = 'error';
                }
            } catch {
                // negeer malformed events
            }
        },
    }));
});
