<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="card card-flush pb-0 bgi-position-y-center bgi-no-repeat mb-10"
                style="background-size: auto calc(100% + 10rem); background-position-x: 100%; background-image: url('{{ asset('metronic_8.2.6/media/illustrations/sketchy-1/4.png') }}')">
                <div class="card-header pt-10">
                    <div class="d-flex align-items-center">
                        <div class="d-flex flex-column">
                            <h2 class="mb-1">Recycle Bin</h2>
                            <div class="text-muted fw-bold">
                                <span>{{ $folders->count() }} folders</span>
                                <span class="mx-3">|</span>
                                <span>{{ $files->count() }} files</span>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="card-body pb-0"><div class="d-flex overflow-auto h-20px"></div></div>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            <div class="card card-flush mb-6">
                <div class="card-header pt-6"><h3 class="card-title">Deleted Folders</h3></div>
                <div class="card-body">
                    <table class="table align-middle table-row-dashed fs-6 gy-5">
                        <thead>
                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                <th>Name</th><th>Deleted at</th><th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="fw-semibold text-gray-600">
                            @forelse ($folders as $folder)
                                <tr>
                                    <td>{{ $folder->name }}</td>
                                    <td>{{ $folder->deleted_at ? formatDateTime($folder->deleted_at) : '-' }}</td>
                                    <td class="text-end">
                                        <button type="button" wire:click="restoreFolder('{{ $folder->id }}')" class="btn btn-sm btn-light-primary">Restore</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">No deleted folders.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card card-flush">
                <div class="card-header pt-6"><h3 class="card-title">Deleted Files</h3></div>
                <div class="card-body">
                    <table class="table align-middle table-row-dashed fs-6 gy-5">
                        <thead>
                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                <th>Name</th><th>Deleted at</th><th class="text-end">Action</th>
                            </tr>
                        </thead>
                        <tbody class="fw-semibold text-gray-600">
                            @forelse ($files as $file)
                                <tr>
                                    <td>{{ $file->name }}</td>
                                    <td>{{ $file->deleted_at ? formatDateTime($file->deleted_at) : '-' }}</td>
                                    <td class="text-end">
                                        <button type="button" wire:click="restore('{{ $file->id }}')" class="btn btn-sm btn-light-primary me-2">Restore</button>
                                        <button type="button" wire:click="deletePermanently('{{ $file->id }}')" onclick="return confirm('Delete permanently?')" class="btn btn-sm btn-light-danger">Delete Permanently</button>
                                    </td>
                                </tr>
                            @empty
                                <tr><td colspan="3" class="text-muted">No deleted files.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
