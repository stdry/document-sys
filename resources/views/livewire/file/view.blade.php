<div class="container-fluid py-4">
    @if (($previewMeta['type'] ?? null) === 'pdf')
        <x-pdf-viewer
            :url="$previewUrl"
            :download-url="$downloadUrl"
            :can-download="$canDownload"
            :watermark="$watermarkText"
            :title="$file->name"
        />
    @elseif (($previewMeta['type'] ?? null) === 'image')
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">{{ $file->name }}</h3>
                @if ($canDownload && $downloadUrl)
                    <a href="{{ $downloadUrl }}" class="btn btn-sm btn-primary">Download</a>
                @endif
            </div>
            <div class="card-body text-center">
                <img src="{{ $previewUrl }}" alt="{{ $file->name }}" class="img-fluid rounded shadow-sm" style="max-height: 80vh;">
            </div>
        </div>
    @elseif (($previewMeta['type'] ?? null) === 'text' && !empty($previewMeta['path']) && is_file($previewMeta['path']))
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <h3 class="card-title mb-0">{{ $file->name }}</h3>
                @if ($canDownload && $downloadUrl)
                    <a href="{{ $downloadUrl }}" class="btn btn-sm btn-primary">Download</a>
                @endif
            </div>
            <div class="card-body">
                <pre class="bg-light p-4 rounded mb-0" style="max-height: 75vh; overflow: auto;">{{ mb_substr((string) @file_get_contents($previewMeta['path']), 0, 200000) }}</pre>
            </div>
        </div>
    @elseif (($previewMeta['type'] ?? null) === 'missing')
        <div class="card">
            <div class="card-body text-center py-15">
                <h4 class="mb-3">{{ $file->name }}</h4>
                <p class="text-muted mb-0">Source file not found on storage. Please upload a file version first.</p>
            </div>
        </div>
    @else
        <div class="card">
            <div class="card-body text-center py-15">
                <h4 class="mb-3">{{ $file->name }}</h4>
                @if (!empty($previewMeta['converting']))
                    <p class="text-muted mb-5">Document preview is being converted to PDF. Please refresh in a moment.</p>
                @else
                    <p class="text-muted mb-5">Inline preview is not available for this file type (.{{ $previewMeta['ext'] ?? '' }}).</p>
                @endif
                @if ($canDownload && $downloadUrl)
                    <a href="{{ $downloadUrl }}" class="btn btn-primary">Download File</a>
                @else
                    <span class="badge badge-light-warning">Preview Only</span>
                @endif
            </div>
        </div>
    @endif
</div>
