@props([
    'url',
    'downloadUrl' => null,
    'canDownload' => false,
    'watermark' => null,
    'title' => 'Document Preview',
])

@php($viewerId = 'pdf-viewer-' . \Illuminate\Support\Str::random(8))

<div id="{{ $viewerId }}" class="border rounded bg-light d-flex flex-column" style="min-height: 75vh;">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 px-4 py-3 bg-white border-bottom">
        <div class="fw-bold text-gray-800 text-truncate" style="max-width: 45%;">{{ $title }}</div>
        <div class="d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-light" data-action="prev">&larr;</button>
            <span class="text-muted fs-7">
                <span data-role="page-num">1</span> / <span data-role="page-count">?</span>
            </span>
            <button type="button" class="btn btn-sm btn-light" data-action="next">&rarr;</button>
            <span class="mx-1 text-gray-300">|</span>
            <button type="button" class="btn btn-sm btn-light" data-action="zoom-out">−</button>
            <span class="text-muted fs-7" data-role="zoom-label">100%</span>
            <button type="button" class="btn btn-sm btn-light" data-action="zoom-in">+</button>
            @if ($canDownload && $downloadUrl)
                <a href="{{ $downloadUrl }}" class="btn btn-sm btn-primary ms-2">Download</a>
            @else
                <span class="badge badge-light-warning ms-2">Preview Only</span>
            @endif
        </div>
    </div>

    <div class="flex-grow-1 overflow-auto p-4 position-relative d-flex flex-column align-items-center"
        data-role="canvas-host"
        @if (! $canDownload) oncontextmenu="return false;" @endif>
        <div data-role="loading" class="text-muted py-10">Loading PDF preview...</div>
        <div data-role="error" class="alert alert-warning d-none my-6"></div>
        <div class="position-relative shadow-sm bg-white d-none" data-role="page-wrapper">
            <canvas data-role="canvas"></canvas>
            @if ($watermark)
                <div style="pointer-events: none; user-select: none; position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; overflow: hidden;">
                    <div style="transform: rotate(-30deg); font-size: 1.5rem; font-weight: 700; color: rgba(0,0,0,0.08); white-space: nowrap;">
                        {{ $watermark }}
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

@once
    <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js" crossorigin="anonymous"></script>
@endonce

<script>
    (function () {
        const root = document.getElementById(@json($viewerId));
        if (!root || typeof pdfjsLib === 'undefined') return;

        pdfjsLib.GlobalWorkerOptions.workerSrc = 'https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';

        const url = @json($url);
        const canvas = root.querySelector('[data-role="canvas"]');
        const ctx = canvas.getContext('2d');
        const pageWrapper = root.querySelector('[data-role="page-wrapper"]');
        const loadingEl = root.querySelector('[data-role="loading"]');
        const errorEl = root.querySelector('[data-role="error"]');
        const pageNumEl = root.querySelector('[data-role="page-num"]');
        const pageCountEl = root.querySelector('[data-role="page-count"]');
        const zoomLabelEl = root.querySelector('[data-role="zoom-label"]');

        let pdfDoc = null;
        let pageNum = 1;
        let scale = 1.2;
        let rendering = false;
        let pendingPage = null;

        function renderPage(num) {
            rendering = true;
            pdfDoc.getPage(num).then(function (page) {
                const viewport = page.getViewport({ scale });
                canvas.height = viewport.height;
                canvas.width = viewport.width;

                const task = page.render({ canvasContext: ctx, viewport });
                task.promise.then(function () {
                    rendering = false;
                    loadingEl.classList.add('d-none');
                    pageWrapper.classList.remove('d-none');
                    pageNumEl.textContent = num;
                    zoomLabelEl.textContent = Math.round((scale / 1.2) * 100) + '%';

                    if (pendingPage !== null) {
                        const next = pendingPage;
                        pendingPage = null;
                        renderPage(next);
                    }
                });
            });
        }

        function queueRender(num) {
            if (rendering) {
                pendingPage = num;
            } else {
                renderPage(num);
            }
        }

        pdfjsLib.getDocument({ url, withCredentials: true }).promise.then(function (doc) {
            pdfDoc = doc;
            pageCountEl.textContent = doc.numPages;
            renderPage(pageNum);
        }).catch(function (err) {
            loadingEl.classList.add('d-none');
            errorEl.textContent = 'Failed to load PDF preview: ' + (err && err.message ? err.message : 'Unknown error');
            errorEl.classList.remove('d-none');
        });

        root.querySelector('[data-action="prev"]').addEventListener('click', function () {
            if (!pdfDoc || pageNum <= 1) return;
            pageNum--;
            queueRender(pageNum);
        });
        root.querySelector('[data-action="next"]').addEventListener('click', function () {
            if (!pdfDoc || pageNum >= pdfDoc.numPages) return;
            pageNum++;
            queueRender(pageNum);
        });
        root.querySelector('[data-action="zoom-in"]').addEventListener('click', function () {
            if (!pdfDoc || scale >= 3.0) return;
            scale = +(scale + 0.2).toFixed(2);
            queueRender(pageNum);
        });
        root.querySelector('[data-action="zoom-out"]').addEventListener('click', function () {
            if (!pdfDoc || scale <= 0.6) return;
            scale = +(scale - 0.2).toFixed(2);
            queueRender(pageNum);
        });
    })();
</script>
