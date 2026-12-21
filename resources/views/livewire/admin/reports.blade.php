<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
            <div class="page-title">
                <h1 class="page-heading text-gray-900 fw-bold fs-3 my-0">Reports &amp; Storage</h1>
            </div>
            <button type="button" wire:click="exportCsv" class="btn btn-sm btn-primary">
                Export CSV Report
            </button>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="row g-5 mb-6">
                <div class="col-md-4">
                    <div class="card card-flush h-100">
                        <div class="card-body">
                            <div class="text-muted fs-7 fw-semibold">Total Files</div>
                            <div class="fs-2hx fw-bold text-gray-900">{{ number_format($totalFiles) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-flush h-100">
                        <div class="card-body">
                            <div class="text-muted fs-7 fw-semibold">Total Folders</div>
                            <div class="fs-2hx fw-bold text-gray-900">{{ number_format($totalFolders) }}</div>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card card-flush h-100">
                        <div class="card-body">
                            <div class="text-muted fs-7 fw-semibold">Storage Used</div>
                            <div class="fs-2hx fw-bold text-gray-900">{{ $storageUsed }}</div>
                            <div class="text-muted fs-8">of {{ $storageQuota }} quota</div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="card card-flush">
                <div class="card-header border-0 pt-6">
                    <h3 class="card-title fw-bold">Top Folders by File Count</h3>
                </div>
                <div class="card-body pt-0">
                    <table class="table align-middle table-row-dashed fs-6 gy-4">
                        <thead>
                            <tr class="text-start text-muted fw-bold fs-7 text-uppercase">
                                <th>Folder</th>
                                <th class="text-end">Files</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($folderBreakdown as $row)
                                <tr>
                                    <td>
                                        <a href="{{ route('folder.index', ['uuid' => $row['id']]) }}" class="fw-semibold text-gray-800 text-hover-primary">
                                            {{ $row['name'] }}
                                        </a>
                                    </td>
                                    <td class="text-end fw-bold">{{ $row['files_count'] }}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="text-center text-muted py-8">No folders found.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
