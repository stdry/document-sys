<div class="d-flex flex-column flex-column-fluid">

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="card card-flush pb-0 bgi-position-y-center bgi-no-repeat mb-10"
                style="background-size: auto calc(100% + 10rem); background-position-x: 100%; background-image: url('{{ asset('metronic_8.2.6/media/illustrations/sketchy-1/4.png') }}')">
                <div class="card-header pt-10">
                    <div class="d-flex align-items-center">
                        <div class="d-flex flex-column">
                            <h2 class="mb-1">{{ $folder->name ?? 'All Folders' }}</h2>
                            <div class="text-muted fw-bold">
                                <a>File Manager</a>
                                <span class="mx-3">|</span>{{ $countSize }}
                                {{-- ,04 MB --}}
                                <span class="mx-3">|</span>{{ $countData }} items
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body pb-0">
                    <div class="d-flex overflow-auto h-20px">
                    </div>
                </div>
            </div>

            <div class="card card-flush">
                <div class="card-header pt-6 pb-4 flex-column align-items-stretch gap-4 border-bottom">
                    {{-- Row 1: Contextual Folder Actions --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-light-primary"
                                data-bs-toggle="modal" data-bs-target="#kt_file_manager_new_folder">
                                <i class="ki-solid ki-add-folder fs-4 me-1"></i>+ Folder
                            </button>
                            <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modal_folder_columns">
                                <i class="ki-outline ki-setting-3 fs-4 me-1"></i>Columns
                            </button>
                            @if($folder)
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modal_folder_meta">
                                    <i class="ki-outline ki-abstract-26 fs-4 me-1"></i>Meta
                                </button>
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modal_folder_numbering">
                                    <i class="ki-outline ki-number fs-4 me-1"></i>Numbering
                                </button>
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modal_retention">
                                    <i class="ki-outline ki-timer fs-4 me-1"></i>Retention
                                </button>
                                <button type="button" class="btn btn-sm btn-light" data-bs-toggle="modal" data-bs-target="#modal_workflow_template">
                                    <i class="ki-outline ki-arrow-right-left fs-4 me-1"></i>Workflow
                                </button>
                                <button type="button" class="btn btn-sm btn-light" wire:click="openFolderShareModal('{{ $folder->id }}')" data-bs-toggle="modal" data-bs-target="#modal_folder_share">
                                    <i class="ki-outline ki-share fs-4 me-1"></i>Share
                                </button>
                            @endif
                        </div>

                        <button type="button" class="btn btn-sm btn-primary px-5"
                            wire:click="updateUploadFiles('Yes')">
                            <i class="ki-solid ki-folder-up fs-4 me-1"></i>Upload Files
                        </button>
                    </div>

                    {{-- Row 2: Search, View Mode & Filter --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center position-relative w-100 w-md-300px">
                            <i class="ki-duotone ki-magnifier fs-3 position-absolute ms-4 text-gray-500">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" wire:model.live.debounce.300ms="query"
                                class="form-control form-control-sm form-control-solid ps-12"
                                placeholder="Search files & folders..." />
                        </div>

                        <div class="d-flex align-items-center gap-2">
                            <div class="btn-group" role="group" aria-label="View mode">
                                <button type="button" wire:click="setViewMode('list')"
                                    class="btn btn-sm {{ $viewMode === 'list' ? 'btn-primary' : 'btn-light-primary' }}">List</button>
                                <button type="button" wire:click="setViewMode('grid')"
                                    class="btn btn-sm {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-light-primary' }}">Grid</button>
                            </div>

                            <div>
                                <button class="btn btn-sm btn-light-primary" data-kt-menu-trigger="click"
                                    data-kt-menu-placement="bottom-end">
                                    <i class="ki-solid ki-filter fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>Filter</button>

                                <div wire:ignore.self class="menu menu-sub menu-sub-dropdown w-250px w-md-300px" data-kt-menu="true"
                                    id="kt_menu_6678170cdb832">
                                    <div class="px-7 py-5">
                                        <div class="fs-5 text-gray-900 fw-bold">Filter Options</div>
                                    </div>
                                    <div class="separator border-gray-200"></div>

                                    <div class="px-7 py-5">
                                        <div class="mb-6">
                                            <label for="folder_filter_status" class="form-label fw-semibold">Status:</label>
                                            <select wire:model="filterStatus" id="folder_filter_status"
                                                class="form-select form-select-sm form-select-solid">
                                                <option value="">All Status</option>
                                                <option value="PENDING">PENDING</option>
                                                <option value="APPROVED">APPROVED</option>
                                                <option value="REJECT">REJECT</option>
                                            </select>
                                        </div>
                                        <div class="mb-6">
                                            <label for="folder_filter_type" class="form-label fw-semibold">File Type:</label>
                                            <select wire:model="filterType" id="folder_filter_type"
                                                class="form-select form-select-sm form-select-solid">
                                                <option value="">All Types</option>
                                                <option value="pdf">PDF</option>
                                                <option value="doc">DOC</option>
                                                <option value="docx">DOCX</option>
                                                <option value="xls">XLS</option>
                                                <option value="xlsx">XLSX</option>
                                                <option value="ppt">PPT</option>
                                                <option value="pptx">PPTX</option>
                                                <option value="jpg">JPG</option>
                                                <option value="png">PNG</option>
                                                <option value="txt">TXT</option>
                                                <option value="zip">ZIP</option>
                                            </select>
                                        </div>

                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" wire:click="resetFilters"
                                                class="btn btn-sm btn-light btn-active-light-primary"
                                                data-kt-menu-dismiss="true">Reset</button>
                                            <button type="button" wire:click="loadItems"
                                                class="btn btn-sm btn-primary"
                                                data-kt-menu-dismiss="true">Apply</button>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card-body">

                    {{-- <livewire:components.upload-files id="upload_files" :error="'upload_files'"> --}}
                    @if ($open_form_upload == 'Yes')
                        <div class="card border border-dashed border-primary bg-light-primary mb-6"
                            x-data="{ isUploading: false, isDragging: false, progress: 0 }"
                            x-on:livewire-upload-start="isUploading = true; progress = 0"
                            x-on:livewire-upload-finish="isUploading = false; progress = 100"
                            x-on:livewire-upload-error="isUploading = false"
                            x-on:livewire-upload-progress="progress = $event.detail.progress">
                            <div class="card-body py-8 px-6 text-center position-relative"
                                :class="{ 'border border-2 border-primary rounded bg-white': isDragging }"
                                x-on:dragover.prevent="isDragging = true"
                                x-on:dragleave.prevent="isDragging = false"
                                x-on:drop.prevent="isDragging = false; const input = $refs.fileInput; input.files = $event.dataTransfer.files; input.dispatchEvent(new Event('change', { bubbles: true }));">

                                <button type="button" wire:click="updateUploadFiles('No')"
                                    class="btn btn-icon btn-sm btn-light position-absolute top-0 end-0 m-3"
                                    title="Close upload panel">
                                    <i class="ki-duotone ki-cross fs-2"><span class="path1"></span><span class="path2"></span></i>
                                </button>

                                <input type="file" id="upload_files" x-ref="fileInput"
                                    class="d-none" wire:model.live="upload_files" multiple />

                                <div class="mb-4">
                                    <i class="ki-duotone ki-file-up fs-3x text-primary">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>

                                <h4 class="fs-5 fw-bold text-gray-900 mb-1">
                                    Drag &amp; drop files here, or
                                    <label for="upload_files" class="text-primary text-decoration-underline cursor-pointer mb-0">
                                        browse from computer
                                    </label>
                                </h4>
                                <div class="text-muted fs-7 mb-4">
                                    Supports PDF, Word, Excel, PowerPoint, Images, TXT, CSV, ZIP &bull; Max 50 MB per file
                                </div>

                                <button type="button" x-on:click="$refs.fileInput.click()"
                                    class="btn btn-sm btn-primary px-6"
                                    x-bind:disabled="isUploading">
                                    <i class="ki-solid ki-folder-up fs-4 me-1"></i> Select Files
                                </button>

                                <div x-show="isUploading" x-cloak class="mt-5 mx-auto" style="max-width: 420px;">
                                    <div class="d-flex justify-content-between fs-7 fw-semibold text-gray-700 mb-1">
                                        <span>Uploading...</span>
                                        <span x-text="progress + '%'"></span>
                                    </div>
                                    <div class="progress h-8px">
                                        <div class="progress-bar progress-bar-striped progress-bar-animated bg-primary"
                                            role="progressbar"
                                            x-bind:style="'width: ' + progress + '%'"></div>
                                    </div>
                                </div>

                                @error('upload_files.*')
                                    <div class="alert alert-danger py-2 px-3 mt-4 mb-0 d-inline-block fs-7">
                                        {{ $message }}
                                    </div>
                                @enderror
                            </div>
                        </div>

                        @if(!empty($folderMetadataDefs))
                            <div class="card border mb-6">
                                <div class="card-header py-4">
                                    <h3 class="card-title fs-6 mb-0">Metadata for uploaded files (applies to this upload)</h3>
                                </div>
                                <div class="card-body pt-0">
                                    <div class="row g-4">
                                        @foreach($folderMetadataDefs as $def)
                                            @php
                                                $key = (string)$def['id'];
                                            @endphp
                                            <div class="col-md-6">
                                                <label class="form-label {{ $def['is_required'] ? 'required' : '' }}">{{ $def['name'] }}</label>
                                                @if(($def['field_type'] ?? 'text') === 'dropdown')
                                                    <select wire:model="uploadMetadataValues.{{ $key }}" class="form-select form-select-solid">
                                                        <option value="">Select...</option>
                                                        @foreach(($def['options'] ?? []) as $opt)
                                                            <option value="{{ $opt }}">{{ $opt }}</option>
                                                        @endforeach
                                                    </select>
                                                @elseif(($def['field_type'] ?? 'text') === 'date')
                                                    <x-date-picker wire:model="uploadMetadataValues.{{ $key }}" placeholder="Select date" />
                                                @elseif(($def['field_type'] ?? 'text') === 'boolean')
                                                    <select wire:model="uploadMetadataValues.{{ $key }}" class="form-select form-select-solid">
                                                        <option value="">Select...</option>
                                                        <option value="1">Yes</option>
                                                        <option value="0">No</option>
                                                    </select>
                                                @elseif(($def['field_type'] ?? 'text') === 'number')
                                                    <input type="number" step="any" wire:model="uploadMetadataValues.{{ $key }}" class="form-control form-control-solid" />
                                                @else
                                                    <input type="text" wire:model="uploadMetadataValues.{{ $key }}" class="form-control form-control-solid" />
                                                @endif
                                                @error('uploadMetadataValues.'.$key)
                                                    <div class="text-danger fs-7 mt-1">{{ $message }}</div>
                                                @enderror
                                            </div>
                                        @endforeach
                                    </div>
                                    <div class="text-muted fs-7 mt-3">Nilai ini disimpan ke metadata file saat upload (Fase 3). Untuk aturan per-folder, gunakan tombol <b>Meta</b>.</div>
                                </div>
                            </div>
                        @endif

                        @if (!empty($uploaded_files))
                            <div class="d-flex flex-column gap-2 mb-6">
                                <div class="fs-7 fw-bold text-gray-600 text-uppercase">Uploaded in this session</div>
                                @foreach ($uploaded_files as $uf)
                                    <div class="d-flex align-items-center justify-content-between bg-white border rounded px-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <i class="ki-duotone ki-check-circle fs-2 text-success">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                            <a href="{{ route('file.index', ['uuid' => $uf->id]) }}"
                                                class="fw-semibold text-gray-800 text-hover-primary">
                                                {{ $uf->name }}
                                            </a>
                                        </div>
                                        <a href="{{ route('file.index', ['uuid' => $uf->id]) }}"
                                            class="btn btn-sm btn-light-primary">
                                            Open
                                        </a>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    @endif

                    {{-- Status banners --}}
                    @if (session()->has('success'))
                        <div class="alert alert-success py-3 px-4 mb-5">{{ session('success') }}</div>
                    @endif
                    @if (session()->has('error'))
                        <div class="alert alert-danger py-3 px-4 mb-5">{{ session('error') }}</div>
                    @endif
                    @if (session()->has('warning'))
                        <div class="alert alert-warning py-3 px-4 mb-5">{{ session('warning') }}</div>
                    @endif

                    <div wire:loading.flex style="display: none;" class="align-items-center text-muted mb-4">
                        <span class="spinner-border spinner-border-sm me-2"></span> Loading...
                    </div>

                    @if (!empty($itemSelected))
                        <div class="d-flex flex-wrap align-items-center gap-2 bg-light-primary rounded p-3 mb-5">
                            <span class="fw-bold me-2">{{ count($itemSelected) }} selected</span>
                            <select wire:model="moveTargetFolderId" class="form-select form-select-sm w-auto">
                                <option value="">Root folder</option>
                                @foreach ($availableFolders as $af)
                                    <option value="{{ $af->id }}">{{ $af->name }}</option>
                                @endforeach
                            </select>
                            <button type="button" wire:click="bulkMove" class="btn btn-sm btn-light-primary">Move</button>
                            <button type="button" wire:click="bulkDownloadZip" class="btn btn-sm btn-light-info">Download ZIP</button>
                            <button type="button"
                                onclick="Swal.fire({ title: 'Move to Recycle Bin?', text: 'Selected items will be moved to the recycle bin.', icon: 'warning', showCancelButton: true, buttonsStyling: false, confirmButtonText: 'Yes, Delete', cancelButtonText: 'Cancel', customClass: { confirmButton: 'btn btn-danger me-3', cancelButton: 'btn btn-light' } }).then((result) => { if (result.isConfirmed) { @this.call('bulkDelete'); } })"
                                class="btn btn-sm btn-light-danger">Delete</button>
                        </div>
                    @endif

                    {{-- Breadcrumbs --}}
                    <div class="d-flex flex-stack flex-wrap gap-3 mt-8 mb-8">
                        <div class="badge badge-lg badge-light-primary">
                            <div class="d-flex align-items-center flex-wrap">
                                <a href="{{ route('folder.index') }}" class="text-primary me-1">
                                    <i class="ki-duotone ki-home fs-2 text-primary me-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </a>

                                @foreach ($ancestors as $ancestor)
                                    <a href="{{ route('folder.index') }}?uuid={{ $ancestor->id }}">{{ $ancestor->name }}</a>
                                    @if (!$loop->last)
                                        <i class="ki-duotone ki-right fs-2 text-primary mx-1"></i>
                                    @endif
                                @endforeach

                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-2 flex-wrap">
                            <select wire:model.live="perPage" class="form-select form-select-sm w-auto">
                                <option value="25">25 / page</option>
                                <option value="50">50 / page</option>
                                <option value="100">100 / page</option>
                            </select>
                            <div class="badge badge-lg badge-primary">
                                <span id="kt_file_manager_items_counter">{{ $totalItems }} items</span>
                            </div>
                        </div>
                    </div>

                    @if ($viewMode === 'grid' && $countData > 0)
                        <div class="row g-4 mb-6">
                            @foreach ($folders as $fd)
                                <div class="col-6 col-md-4 col-lg-3">
                                    <div class="card card-bordered p-4 h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <input class="form-check-input" type="checkbox" wire:model.live="itemSelected" value="{{ $fd->id }}" />
                                            <i class="ki-duotone ki-folder fs-2x text-primary"><span class="path1"></span><span class="path2"></span></i>
                                        </div>
                                        <a href="{{ route('folder.index', ['uuid' => $fd->id]) }}" class="fw-bold text-gray-800 text-hover-primary text-truncate">{{ $fd->name }}</a>
                                        <div class="text-muted fs-8 mt-1">{{ optional($fd->updated_at)->diffForHumans() }}</div>
                                    </div>
                                </div>
                            @endforeach
                            @foreach ($files as $fl)
                                <div class="col-6 col-md-4 col-lg-3">
                                    <div class="card card-bordered p-4 h-100">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <input class="form-check-input" type="checkbox" wire:model.live="itemSelected" value="{{ $fl->id }}" />
                                            <i class="ki-duotone ki-file fs-2x text-info"><span class="path1"></span><span class="path2"></span></i>
                                        </div>
                                        <a href="{{ route('file.index', ['uuid' => $fl->id]) }}" class="fw-bold text-gray-800 text-hover-primary text-truncate">{{ $fl->name }}</a>
                                        <div class="text-muted fs-8 mt-1">{{ optional($fl->updated_at)->diffForHumans() }}</div>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    @if ($viewMode === 'grid' && $countData === 0)
                        <div class="text-center py-15 text-muted">
                            <div class="fs-5 fw-semibold">No items found.</div>
                            <div class="fs-7">Start creating new folders or uploading a new file!</div>
                        </div>
                    @endif

                    @if ($viewMode === 'list')
                    <div class="table-responsive">
                    <table id="docsys_file_manager_list"
                        class="table align-middle table-row-dashed fs-6 gy-5">
                        <thead>
                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                <th class="w-10px pe-2">
                                    <div class="form-check form-check-sm form-check-custom form-check-solid me-3">
                                        <input class="form-check-input" type="checkbox" data-kt-check="true"
                                            data-kt-check-target="#kt_file_manager_list .form-check-input"
                                            value="1" />
                                    </div>
                                </th>
                                @foreach($visibleColumns as $key => $col)
                                    @php
                                        $isSortable = in_array($key, ['name', 'updated_at', 'document_number', 'due_date']);
                                    @endphp
                                    <th class="{{ $key === 'name' ? 'min-w-250px' : 'min-w-125px' }}">
                                        @if($isSortable)
                                            <a href="#" wire:click.prevent="setSort('{{ $key }}')" class="text-gray-500 text-hover-primary">
                                                {{ $col['label'] }}
                                                @if($sortBy === $key)
                                                    <span>{{ $sortDir === 'asc' ? '↑' : '↓' }}</span>
                                                @endif
                                            </a>
                                        @else
                                            {{ $col['label'] }}
                                        @endif
                                    </th>
                                @endforeach
                                <th class="w-125px"></th>
                            </tr>
                        </thead>

                        <tbody class="fw-semibold text-gray-600">

                            @foreach ($folders as $fd)
                                <tr>
                                    <td>
                                        <div class="form-check form-check-sm form-check-custom form-check-solid">
                                            <input class="form-check-input" type="checkbox"
                                                wire:model.live="itemSelected" value="{{ $fd->id }}" />
                                        </div>
                                    </td>
                                    @foreach($visibleColumns as $key => $col)
                                        <td>
                                            @switch($key)
                                                @case('name')
                                                    <div class="d-flex align-items-center">
                                                        <a href="{{ route('folder.index') }}?uuid={{ $fd->id }}" class="text-gray-800 text-hover-primary">
                                                            <span class="icon-wrapper">
                                                                @if (empty($fd->approval_status))
                                                                    <i class="fas fa-folder fs-2x text-grey me-4"></i>
                                                                @elseif ($fd->approval_status == 'Approved')
                                                                    <i class="fas fa-folder fs-2x text-success me-4" title="Approved"></i>
                                                                @elseif ($fd->approval_status == 'Rejected')
                                                                    <i class="fas fa-folder fs-2x text-danger me-4" title="Rejected"></i>
                                                                @else
                                                                    <i class="fas fa-folder fs-2x text-warning me-4" title="Waiting Approval"></i>
                                                                @endif
                                                            </span>
                                                        </a>
                                                        <a href="{{ route('folder.index') }}?uuid={{ $fd->id }}" class="text-gray-800 text-hover-primary">{{ $fd->name }}</a>
                                                    </div>
                                                    @break
                                                @case('updated_at')
                                                    {{ formatDateID($fd->updated_at) }}
                                                    @break
                                                @case('status')
                                                    <span class="badge badge-light">{{ $fd->approval_status ?: '-' }}</span>
                                                    @break
                                                @default
                                                    <span class="text-muted">-</span>
                                            @endswitch
                                        </td>
                                    @endforeach
                                    <td class="text-end" data-kt-filemanager-table="action_dropdown">
                                        <div class="d-flex justify-content-end">
                                            <div class="ms-2">
                                                <button type="button" disabled title="Share (available on files)" class="btn btn-sm btn-icon btn-light">
                                                    <i class="fas fa-share fs-5 m-0"></i>
                                                </button>
                                            </div>
                                            <div class="ms-2">
                                                <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary me-2"
                                                    data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                                    <i class="fas fa-gear fs-5 m-0"></i>
                                                </button>
                                                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-150px py-4" data-kt-menu="true">
                                                    <div class="menu-item px-3"><a href="#" class="menu-link px-3">Modify</a></div>
                                                    <div class="menu-item px-3"><a wire:click="setModalFolderId('{{ $fd->id }}')" href="#" data-bs-toggle="modal" data-bs-target="#modal_retention" class="menu-link px-3">Retention</a></div>
                                                    <div class="menu-item px-3"><a href="#" class="menu-link px-3">Duplicate</a></div>
                                                    <div class="menu-item px-3"><a href="#" class="menu-link text-danger px-3" data-kt-filemanager-table-filter="delete_row">Delete</a></div>
                                                </div>
                                            </div>
                                            <div class="ms-2" data-kt-filemanger-table="copy_link">
                                                <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary" disabled title="Folder download (ZIP) belum tersedia">
                                                    <i class="fas fa-download fs-5 m-0"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                            @foreach ($files as $fl)
                                <tr>
                                    <td>
                                        <div class="form-check form-check-sm form-check-custom form-check-solid">
                                            <input id="check_file_{{ $fl->id }}" class="form-check-input" type="checkbox" name="check_file_{{ $fl->id }}"
                                                wire:model.live="itemSelected" value="{{ $fl->id }}" />
                                        </div>
                                    </td>
                                    @foreach($visibleColumns as $key => $col)
                                        <td>
                                            @if($key === 'name')
                                                @php
                                                    $ext = strtolower((string)($fl->attachment->file_type ?? pathinfo((string)$fl->name, PATHINFO_EXTENSION)));
                                                    $icon = match(true) {
                                                        in_array($ext, ['pdf']) => ['ki-file', 'text-danger'],
                                                        in_array($ext, ['doc','docx']) => ['ki-file', 'text-primary'],
                                                        in_array($ext, ['xls','xlsx','csv']) => ['ki-file', 'text-success'],
                                                        in_array($ext, ['ppt','pptx']) => ['ki-file', 'text-warning'],
                                                        in_array($ext, ['jpg','jpeg','png','gif','webp']) => ['ki-picture', 'text-info'],
                                                        in_array($ext, ['zip','rar','7z']) => ['ki-folder-down', 'text-dark'],
                                                        default => ['ki-file', 'text-gray-600'],
                                                    };
                                                    $wf = $fl->latestWorkflowInstance ?? null;
                                                @endphp
                                                <div class="d-flex align-items-center">
                                                    <a href="{{ route('file.index') }}?uuid={{ $fl->id }}" class="me-3 position-relative">
                                                        <i class="ki-duotone {{ $icon[0] }} fs-2x {{ $icon[1] }}">
                                                            <span class="path1"></span><span class="path2"></span>
                                                        </i>
                                                    </a>
                                                    <div class="d-flex flex-column">
                                                        <div class="d-flex align-items-center flex-wrap gap-2">
                                                            <a href="{{ route('file.index') }}?uuid={{ $fl->id }}" class="text-gray-800 text-hover-primary fw-semibold">{{ $fl->name }}</a>
                                                            @if($fl->lock_status)
                                                                <span class="badge badge-light-warning fs-9">Locked</span>
                                                            @endif
                                                            @if($wf && in_array($wf->status, ['pending','in_progress']))
                                                                <span class="badge badge-light-info fs-9">In workflow</span>
                                                            @elseif($wf && $wf->status === 'approved')
                                                                <span class="badge badge-light-success fs-9">Approved</span>
                                                            @elseif($wf && $wf->status === 'rejected')
                                                                <span class="badge badge-light-danger fs-9">Rejected</span>
                                                            @endif
                                                            @if(($fl->active_shares_count ?? 0) > 0)
                                                                <span class="badge badge-light-primary fs-9">Shared</span>
                                                            @endif
                                                            @if(!empty($fl->ocr_status) && $fl->ocr_status !== 'pending')
                                                                <span class="badge badge-light fs-9">OCR: {{ $fl->ocr_status }}</span>
                                                            @endif
                                                        </div>
                                                        @if($fl->document_number)
                                                            <span class="text-muted fs-8">{{ $fl->document_number }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            @elseif($key === 'document_number')
                                                {{ $fl->document_number ?: '-' }}
                                            @elseif($key === 'owner')
                                                {{ $fl->createdBy->name ?? '-' }}
                                            @elseif($key === 'size')
                                                {{ $fl->attachment ? bytesToHuman($fl->attachment->file_size) : '-' }}
                                            @elseif($key === 'file_type')
                                                {{ strtoupper($fl->attachment->file_type ?? pathinfo((string)$fl->name, PATHINFO_EXTENSION) ?: '-') }}
                                            @elseif($key === 'tags')
                                                <span class="badge badge-light-success">Document</span>
                                            @elseif($key === 'updated_at')
                                                {{ formatDateID($fl->updated_at) }}
                                            @elseif($key === 'due_date')
                                                {{ $fl->due_date ? \Carbon\Carbon::parse($fl->due_date)->format('d M Y') : '-' }}
                                            @elseif($key === 'status')
                                                <span class="badge {{ $fl->approval_status === 'Approved' ? 'badge-light-success' : ($fl->approval_status === 'Rejected' ? 'badge-light-danger' : ($fl->approval_status ? 'badge-light-warning' : 'badge-light')) }}">{{ $fl->approval_status ?: 'Draft' }}</span>
                                            @elseif(str_starts_with($key, 'meta:'))
                                                @php
                                                    $metaName = $col['label'] ?? '';
                                                    $metaVal = optional($fl->metadatas->first(function($m) use ($metaName){ return strcasecmp((string)$m->name, (string)$metaName) === 0; }))->value;
                                                @endphp
                                                {{ $metaVal !== null && $metaVal !== '' ? $metaVal : '-' }}
                                            @else
                                                <span class="text-muted">-</span>
                                            @endif
                                        </td>
                                    @endforeach
                                    <td class="text-end" data-kt-filemanager-table="action_dropdown">
                                        <div class="d-flex justify-content-end">
                                            <div class="ms-2">
                                                <button type="button" wire:click="openShareModal('{{ $fl->id }}')" data-bs-toggle="modal" data-bs-target="#kt_modal_folder_share_file" title="Share" class="btn btn-sm btn-icon btn-light btn-active-light-primary">
                                                    <i class="fas fa-share fs-5 m-0"></i>
                                                </button>
                                            </div>
                                            <div class="ms-2">
                                                <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary me-2" data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                                    <i class="fas fa-gear fs-5 m-0"></i>
                                                </button>
                                                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-150px py-4" data-kt-menu="true">
                                                    <div class="menu-item px-3"><a href="{{ route('file.edit', ['uuid' => $fl->id]) }}" class="menu-link px-3">Edit / Metadata</a></div>
                                                    <div class="menu-item px-3"><a href="#" class="menu-link px-3">Edit in ..</a></div>
                                                    <div class="menu-item px-3"><a wire:click="setModalFileId('{{ $fl->id }}')" href="#" data-bs-toggle="modal" data-bs-target="#modal_retention" class="menu-link px-3">Retention</a></div>
                                                    <div class="menu-item px-3"><a wire:click="openShareModal('{{ $fl->id }}')" href="#" data-bs-toggle="modal" data-bs-target="#kt_modal_folder_share_file" class="menu-link px-3">Share</a></div>
                                                    <div class="menu-item px-3"><a wire:click="setModalFileId('{{ $fl->id }}')" href="#" data-bs-toggle="modal" data-bs-target="#kt_modal_duplicate_file_to_folder" class="menu-link px-3">Duplicate</a></div>
                                                    <div class="menu-item px-3"><a wire:click="del_file('{{ $fl->id }}')" class="menu-link text-danger px-3">Delete</a></div>
                                                </div>
                                            </div>
                                            <div class="ms-2" data-kt-filemanger-table="copy_link">
                                                <a href="{{ route('public.download.files', $fl->id) }}" class="btn btn-sm btn-icon btn-light btn-active-light-primary" title="Download" target="_blank">
                                                    <i class="fas fa-download fs-5 m-0"></i>
                                                </a>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                    </div>

                    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mt-5">
                        <div class="text-muted fs-7">Showing page {{ $page }} of {{ $totalPages }} ({{ $totalItems }} items)</div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-sm btn-light" wire:click="previousPage" @disabled($page <= 1)>Prev</button>
                            <button type="button" class="btn btn-sm btn-light" wire:click="nextPage" @disabled($page >= $totalPages)>Next</button>
                        </div>
                    </div>
                                        @endif
                </div>
            </div>

            {{-- Workflow Template Builder (Fase 5) --}}
            @if($folder)
            <div wire:ignore.self class="modal fade" id="modal_workflow_template" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Workflow Template (Folder)</h3>
                            <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"><i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i></button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted fs-7 mb-4">Template ini dipakai otomatis saat file diupload ke folder ini (trigger upload). Step dijalankan serial.</p>
                            <div class="row g-3 mb-4">
                                <div class="col-md-5">
                                    <label class="form-label">Template name</label>
                                    <input type="text" class="form-control form-control-solid" wire:model="workflow_template_name">
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label">Type</label>
                                    <select class="form-select form-select-solid" wire:model="workflow_template_type">
                                        <option value="approval">Approval</option>
                                        <option value="review">Review</option>
                                        <option value="signature">Signature</option>
                                    </select>
                                </div>
                                <div class="col-md-2">
                                    <label class="form-label">Mode</label>
                                    <select class="form-select form-select-solid" wire:model="workflow_template_resolution">
                                        <option value="serial">Serial</option>
                                        <option value="parallel">Parallel</option>
                                    </select>
                                </div>
                                <div class="col-md-2 d-flex align-items-end">
                                    <label class="form-check form-switch form-check-custom form-check-solid mb-3">
                                        <input class="form-check-input" type="checkbox" wire:model="workflow_template_is_active" />
                                        <span class="form-check-label">Active</span>
                                    </label>
                                </div>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-row-dashed align-middle fs-7">
                                    <thead><tr class="text-gray-500"><th>Step</th><th>Action</th><th>Assignee email</th><th class="w-50px"></th></tr></thead>
                                    <tbody>
                                        @foreach($workflow_steps as $i => $step)
                                            <tr>
                                                <td><input type="text" class="form-control form-control-sm form-control-solid" wire:model="workflow_steps.{{ $i }}.step_name" placeholder="Step name"></td>
                                                <td>
                                                    <select class="form-select form-select-sm form-select-solid" wire:model="workflow_steps.{{ $i }}.action_type">
                                                        <option value="approve">Approve</option>
                                                        <option value="review">Review</option>
                                                        <option value="sign">Sign</option>
                                                    </select>
                                                </td>
                                                <td><input type="email" class="form-control form-control-sm form-control-solid" wire:model="workflow_steps.{{ $i }}.assignee_email" placeholder="user@company.com"></td>
                                                <td><button type="button" class="btn btn-sm btn-icon btn-light-danger" wire:click="removeWorkflowStep({{ $i }})"><i class="ki-duotone ki-trash fs-5"><span class="path1"></span><span class="path2"></span><span class="path3"></span><span class="path4"></span><span class="path5"></span></i></button></td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                            @error('workflow_steps') <div class="text-danger fs-7">{{ $message }}</div> @enderror
                            <button type="button" class="btn btn-sm btn-light-primary" wire:click="addWorkflowStep"><i class="ki-duotone ki-plus fs-4"></i> Add step</button>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" wire:click="saveWorkflowTemplate">Save Template</button>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Retention --}}
            <div wire:ignore.self class="modal fade" id="modal_retention" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Edit retention</h3>

                            <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                                aria-label="Close">
                                <i class="ki-duotone ki-cross fs-1">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                        </div>

                        <form wire:submit="retention_store">

                            <div class="modal-body">

                                <div class="mb-10">
                                    <div class="mb-3">
                                        <div class="fs-7 fw-semibold text-muted">You can choose date for this
                                            {{ $obj }} to be automatically deleted after certain time.</div>
                                    </div>
                                    <div class="fv-row">
                                        <div class="btn-group w-100" data-kt-buttons="true"
                                            data-kt-buttons-target="[data-kt-button]">
                                            <label
                                                class="btn btn-outline btn-active-success btn-color-muted {{ $retention_status == 'Auto' ? 'active' : '' }}"
                                                data-kt-button="true">
                                                <input class="btn-check retention_status_radio" type="radio"
                                                    wire:model.live="retention_status" value="Auto" />Auto
                                                (inherit)
                                            </label>
                                            <label
                                                class="btn btn-outline btn-active-success btn-color-muted {{ $retention_status == 'Active' ? 'active' : '' }}"
                                                data-kt-button="true">
                                                <input class="btn-check retention_status_radio" type="radio"
                                                    wire:model.live="retention_status" value="Active" />Active
                                            </label>
                                            <label
                                                class="btn btn-outline btn-active-success btn-color-muted {{ $retention_status == 'Inactive' ? 'active' : '' }}"
                                                data-kt-button="true">
                                                <input class="btn-check retention_status_radio" type="radio"
                                                    wire:model.live="retention_status" value="Inactive" />Inactive
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                @if ($retention_status == 'Active')
                                    <div class="d-flex flex-column mb-5 fv-row">
                                        <label class="fs-5 fw-semibold mb-2">After</label>
                                        <x-datetime-picker wire:model="retention_date_end" id="retention_date_end" placeholder="Select retention date & time" required />
                                    </div>

                                    <div class="d-flex flex-column fv-row">
                                        <h4 class="fs-5 fw-semibold text-gray-800">Take the following action</h4>
                                        <div class="d-flex flex-column mb-10 fv-row">
                                            <select wire:model.live="retention_action" name="user_group"
                                                id="retention_action" class="form-select form-select-solid">
                                                <option value="Move to Recycle Bin">Move to Recycle Bin</option>
                                                <option value="Delete">Delete permanently</option>
                                                <option value="Archive">Archive to folder</option>
                                            </select>
                                        </div>
                                    </div>
                                @endif

                            </div>

                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Create</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <div wire:ignore.self class="modal fade" id="kt_file_manager_new_folder" tabindex="-1"
                aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">New Folder</h3>

                            <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                                aria-label="Close">
                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span
                                        class="path2"></span></i>
                            </div>
                        </div>

                        <form class="py-4 d-flex flex-column gap-5" wire:submit.prevent='store'>

                            <div class="modal-body">
                                <div class="form-group">
                                    <input type="text" class="form-control" wire:model="folder_name"
                                        id="folder_name" placeholder="Folder Name" autocomplete="Folder">
                                </div>
                            </div>

                            <div class="modal-footer">
                                <button type="submit" class="btn btn-primary">Create</button>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            <div class="d-none" data-kt-filemanager-template="rename">
                <div class="fv-row">
                    <div class="d-flex align-items-center">
                        <span id="kt_file_manager_rename_folder_icon"></span>
                        <input type="text" id="kt_file_manager_rename_input" name="rename_folder_name"
                            placeholder="Enter the new folder name" class="form-control mw-250px me-3"
                            value="" />
                        <button class="btn btn-icon btn-light-primary me-3" id="kt_file_manager_rename_folder">
                            <i class="ki-duotone ki-check fs-1"></i>
                        </button>
                        <button class="btn btn-icon btn-light-danger" id="kt_file_manager_rename_folder_cancel">
                            <span class="indicator-label">
                                <i class="ki-duotone ki-cross fs-1">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </span>
                            <span class="indicator-progress">
                                <span class="spinner-border spinner-border-sm align-middle"></span>
                            </span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="d-none" data-kt-filemanager-template="action">
                <div class="d-flex justify-content-end">
                    <div class="ms-2" data-kt-filemanger-table="copy_link">
                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                            data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                            <i class="ki-duotone ki-fasten fs-5 m-0">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                        </button>
                        <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-300px"
                            data-kt-menu="true">
                            <div class="card card-flush">
                                <div class="card-body p-5">
                                    <div class="d-flex" data-kt-filemanger-table="copy_link_generator">
                                        <div class="me-5" data-kt-indicator="on">
                                            <span class="indicator-progress">
                                                <span
                                                    class="spinner-border spinner-border-sm align-middle ms-2"></span>
                                            </span>
                                        </div>
                                        <div class="fs-6 text-gray-900">Generating Share Link...
                                        </div>
                                    </div>
                                    <div class="d-flex flex-column text-start d-none"
                                        data-kt-filemanger-table="copy_link_result">
                                        <div class="d-flex mb-3">
                                            <i class="ki-duotone ki-check fs-2 text-success me-3"></i>
                                            <div class="fs-6 text-gray-900">Share Link Generated
                                            </div>
                                        </div>
                                        <input type="text" class="form-control form-control-sm"
                                            value="https://path/to/file/or/folder/" />
                                        <div class="text-muted fw-normal mt-2 fs-8 px-3">Read
                                            only.
                                            <a href="apps/file-manager/settings/.html" class="ms-2">Change
                                                permissions</a>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="ms-2">
                        <button type="button" class="btn btn-sm btn-icon btn-light btn-active-light-primary"
                            data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                            <i class="ki-duotone ki-dots-square fs-5 m-0">
                                <span class="path1"></span>
                                <span class="path2"></span>
                                <span class="path3"></span>
                                <span class="path4"></span>
                            </i>
                        </button>
                        <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-150px py-4"
                            data-kt-menu="true">
                            <div class="menu-item px-3">
                                <a href="#" class="menu-link px-3">Download File</a>
                            </div>
                            <div class="menu-item px-3">
                                <a href="#" class="menu-link px-3"
                                    data-kt-filemanager-table="rename">Rename</a>
                            </div>
                            <div class="menu-item px-3">
                                <a href="#" class="menu-link px-3" data-kt-filemanager-table-filter="move_row"
                                    data-bs-toggle="modal" data-bs-target="#kt_modal_move_to_folder">Move to
                                    folder</a>
                            </div>
                            <div class="menu-item px-3">
                                <a href="#" class="menu-link text-danger px-3"
                                    data-kt-filemanager-table-filter="delete_row">Delete</a>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="d-none" data-kt-filemanager-template="checkbox">
                <div class="form-check form-check-sm form-check-custom form-check-solid">
                    <input class="form-check-input" type="checkbox" value="1" />
                </div>
            </div>

            <div class="modal fade" id="kt_modal_upload" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <form class="form" action="none" id="kt_modal_upload_form">
                            <div class="modal-header">
                                <h2 class="fw-bold">Upload files</h2>
                                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                    <i class="ki-duotone ki-cross fs-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                            <div class="modal-body pt-10 pb-15 px-lg-17">
                                <div class="form-group">

                                    {{-- <div class="dropzone-select">
                                        <div class="dz-message needsclick">
                                            <i class="ki-duotone ki-file-up text-primary fs-3x">
                                                <span class="path1"></span>
                                                <span class="path2"></span>
                                            </i>
                                            <div class="ms-4">
                                                <h3 class="fs-5 fw-bold text-gray-900 mb-1">Drop files here or click to upload.</h3>
                                                <span class="fs-7 fw-semibold text-gray-500">Upload up to 10 files</span>
                                            </div>
                                        </div>
                                    </div> --}}

                                    <div class="dropzone dropzone-queue mb-2" id="kt_modal_upload_dropzone">
                                        <div class="dropzone-panel mb-4">
                                            {{-- <a class="dropzone-select btn btn-sm btn-primary me-2">Click, or drag file here</a> --}}

                                            <a class="dropzone-select btn btn-lg btn-flex btn-primary px-6 me-2">
                                                <i class="ki-duotone ki-graph-3 fs-2x"><span
                                                        class="path1"></span><span class="path2"></span></i>
                                                <span class="d-flex flex-column align-items-start ms-2">
                                                    <span class="fs-3 fw-bold">Upload</span>
                                                    <span class="fs-7">Click, or drag file here</span>
                                                </span>
                                            </a>

                                            <a class="dropzone-upload btn btn-lg btn-light-primary me-2">Upload
                                                All</a>
                                            <a class="dropzone-remove-all btn btn-lg btn-light-danger">Remove
                                                All</a>
                                        </div>
                                        <div class="dropzone-items wm-200px">
                                            <div class="dropzone-item p-5" style="display:none">
                                                <div class="dropzone-file">
                                                    <div class="dropzone-filename text-gray-900"
                                                        title="some_image_file_name.jpg">
                                                        <span data-dz-name="">some_image_file_name.jpg</span>
                                                        <strong>(
                                                            <span data-dz-size="">340kb</span>)</strong>
                                                    </div>
                                                    <div class="dropzone-error mt-0" data-dz-errormessage="">
                                                    </div>
                                                </div>
                                                <div class="dropzone-progress">
                                                    <div class="progress bg-gray-300">
                                                        <div class="progress-bar bg-primary" role="progressbar"
                                                            aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"
                                                            data-dz-uploadprogress=""></div>
                                                    </div>
                                                </div>
                                                <div class="dropzone-toolbar">
                                                    <span class="dropzone-start">
                                                        <i class="ki-duotone ki-to-right fs-1"></i>
                                                    </span>
                                                    <span class="dropzone-cancel" data-dz-remove=""
                                                        style="display: none;">
                                                        <i class="ki-duotone ki-cross fs-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                    <span class="dropzone-delete" data-dz-remove="">
                                                        <i class="ki-duotone ki-cross fs-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>
                                                    </span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                    {{-- <span class="form-text pt-35 fs-6 text-muted">Max file size is 1MB per file.</span> --}}

                                </div>
                            </div>

                            <div class="modal-footer">
                                {{-- <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button> --}}
                                <button type="button" class="btn btn-primary">Save</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div wire:ignore.self class="modal fade" id="kt_modal_move_to_folder" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <form class="form" wire:submit.prevent="bulkMove" id="kt_modal_move_to_folder_form">
                            <div class="modal-header">
                                <h2 class="fw-bold">Move to folder</h2>
                                <button type="button" class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                    <i class="ki-duotone ki-cross fs-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </button>
                            </div>
                            <div class="modal-body pt-10 pb-15 px-lg-17">
                                <div class="form-group fv-row">
                                    <div class="d-flex">
                                        <div class="form-check form-check-custom form-check-solid">
                                            <input class="form-check-input me-3" wire:model="moveTargetFolderId"
                                                name="move_to_folder" type="radio" value=""
                                                id="kt_modal_move_to_folder_root" />
                                            <label class="form-check-label" for="kt_modal_move_to_folder_root">
                                                <div class="fw-bold">
                                                    <i class="ki-duotone ki-home fs-2 text-primary me-2">
                                                        <span class="path1"></span>
                                                        <span class="path2"></span>
                                                    </i>Root folder
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                    @foreach ($availableFolders as $af)
                                        <div class="separator separator-dashed my-5"></div>
                                        <div class="d-flex">
                                            <div class="form-check form-check-custom form-check-solid">
                                                <input class="form-check-input me-3" wire:model="moveTargetFolderId"
                                                    name="move_to_folder" type="radio" value="{{ $af->id }}"
                                                    id="kt_modal_move_to_folder_{{ $af->id }}" />
                                                <label class="form-check-label"
                                                    for="kt_modal_move_to_folder_{{ $af->id }}">
                                                    <div class="fw-bold">
                                                        <i class="ki-duotone ki-folder fs-2 text-primary me-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>{{ $af->name }}
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                                <div class="d-flex flex-center mt-12">
                                    <button type="button" class="btn btn-light me-3" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-primary" data-bs-dismiss="modal">
                                        <span class="indicator-label">Move</span>
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            </div>

            <div class="modal fade" id="kt_modal_duplicate_file_to_folder" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <form>
                            <div class="modal-header">
                                <h2 class="fw-bold">Duplicate file </h2>
                                <div class="btn btn-icon btn-sm btn-active-icon-primary" data-bs-dismiss="modal">
                                    <i class="ki-duotone ki-cross fs-1">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                </div>
                            </div>
                            <div class="modal-body pt-10 pb-15 px-lg-17">
                                <div class="form-group fv-row">

                                    @foreach ($folders as $folder)
                                        <div class="d-flex">
                                            <div class="form-check form-check-custom form-check-solid">
                                                <input class="form-check-input me-3" wire:model="selected_folder_id"
                                                    type="radio" value="{{ $folder->id }}"
                                                    id="kt_modal_duplicate_file_to_folder_{{ $folder->id }}" />
                                                <label class="form-check-label"
                                                    for="kt_modal_duplicate_file_to_folder_{{ $folder->id }}">
                                                    <div class="fw-bold">
                                                        <i class="ki-duotone ki-folder fs-2 text-primary me-2">
                                                            <span class="path1"></span>
                                                            <span class="path2"></span>
                                                        </i>{{ $folder->name }}
                                                    </div>
                                                </label>
                                            </div>
                                        </div>
                                        <div class='separator separator-dashed my-5'></div>
                                    @endforeach
                                </div>
                                <div class="d-flex flex-center mt-12">
                                    <button wire:click="duplicateFile" class="btn btn-primary">
                                        <span class="indicator-label">Duplicate</span>
                                    </button>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
            </div>

            {{-- Columns Modal (Fase 3) --}}
            <div wire:ignore.self class="modal fade" id="modal_folder_columns" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Columns</h3>
                            <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted fs-7 mb-4">Pilih kolom yang ditampilkan untuk folder ini (tersimpan per user).</p>
                            <div class="row g-2">
                                @foreach($columnOptions as $key => $meta)
                                    <div class="col-6">
                                        <label class="form-check form-check-custom form-check-solid">
                                            <input class="form-check-input" type="checkbox" wire:model="enabledColumns" value="{{ $key }}" @disabled(!empty($meta['locked']))>
                                            <span class="form-check-label">{{ $meta['label'] ?? $key }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            <div class="separator my-4"></div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">Rows per page</label>
                                    <select wire:model="perPage" class="form-select form-select-solid">
                                        <option value="25">25</option>
                                        <option value="50">50</option>
                                        <option value="100">100</option>
                                    </select>
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Default sort</label>
                                    <select wire:model="sortBy" class="form-select form-select-solid">
                                        <option value="name">Name</option>
                                        <option value="updated_at">Last Modified</option>
                                        <option value="document_number">Number</option>
                                        <option value="due_date">Due Date</option>
                                    </select>
                                </div>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" wire:click="savePreferences" data-bs-dismiss="modal">Save</button>
                        </div>
                    </div>
                </div>
            </div>

            @if($folder)
            {{-- Folder Meta Modal (Fase 3) --}}
            <div wire:ignore.self class="modal fade" id="modal_folder_meta" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered modal-lg">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Folder Metadata Schema</h3>
                            <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted fs-7 mb-4">Pilih metadata yang berlaku untuk folder <b>{{ $folder->name }}</b>. Metadata yang dipilih akan muncul di form upload dan bisa ditampilkan sebagai kolom.</p>
                            <div class="table-responsive">
                                <table class="table table-row-dashed align-middle fs-7">
                                    <thead>
                                        <tr class="text-gray-500 fw-semibold">
                                            <th>Use</th>
                                            <th>Metadata</th>
                                            <th>Type</th>
                                            <th>Required</th>
                                            <th>Inherit to subfolders</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($availableMetadataDefs as $m)
                                            @php
                                                $mid = (string)$m['id'];
                                            @endphp
                                            <tr>
                                                <td>
                                                    <input type="checkbox" class="form-check-input" wire:model="folderMetaSelection.{{ $mid }}.enabled">
                                                </td>
                                                <td class="fw-semibold">{{ $m['name'] }}</td>
                                                <td>{{ $m['field_type'] ?? 'text' }}</td>
                                                <td>
                                                    <input type="checkbox" class="form-check-input" wire:model="folderMetaSelection.{{ $mid }}.required">
                                                </td>
                                                <td>
                                                    <input type="checkbox" class="form-check-input" wire:model="folderMetaSelection.{{ $mid }}.inherit">
                                                </td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="text-muted">Belum ada definisi metadata. Buat dulu di menu Metadata.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" wire:click="saveFolderMetadataConfig" data-bs-dismiss="modal">Save</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Folder Numbering Modal (Fase 3) --}}
            <div wire:ignore.self class="modal fade" id="modal_folder_numbering" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Numbering Rule</h3>
                            <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            <p class="text-muted fs-7 mb-4">Aturan nomor dokumen otomatis untuk file baru di folder ini.</p>
                            <div class="mb-4">
                                <label class="form-check form-switch form-check-custom form-check-solid">
                                    <input class="form-check-input" type="checkbox" wire:model="numbering_is_active" />
                                    <span class="form-check-label">Active</span>
                                </label>
                            </div>
                            <div class="row g-3">
                                <div class="col-6">
                                    <label class="form-label">Prefix</label>
                                    <input type="text" wire:model="numbering_prefix" class="form-control form-control-solid" placeholder="DOC" />
                                </div>
                                <div class="col-6">
                                    <label class="form-label">Date format (PHP)</label>
                                    <input type="text" wire:model="numbering_date_format" class="form-control form-control-solid" placeholder="Y / Ym / Ymd" />
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Separator</label>
                                    <input type="text" wire:model="numbering_separator" class="form-control form-control-solid" />
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Padding</label>
                                    <input type="number" min="2" max="10" wire:model="numbering_padding" class="form-control form-control-solid" />
                                </div>
                                <div class="col-4">
                                    <label class="form-label">Next counter</label>
                                    <input type="number" min="1" wire:model="numbering_next_counter" class="form-control form-control-solid" />
                                </div>
                            </div>
                            <div class="bg-light rounded p-3 mt-4 fs-7">
                                <span class="text-muted">Preview:</span>
                                <span class="fw-bold">{{ collect([$numbering_prefix ?: null, $numbering_date_format ? now()->format($numbering_date_format) : null, str_pad((string)($numbering_next_counter ?: 1), max(2,(int)$numbering_padding), '0', STR_PAD_LEFT)])->filter()->implode($numbering_separator ?: '-') }}</span>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                            <button type="button" class="btn btn-primary" wire:click="saveNumberingRule" data-bs-dismiss="modal">Save</button>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            {{-- Folder Share Modal (Fase 4) --}}
            <div wire:ignore.self class="modal fade" id="modal_folder_share" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Share Folder</h3>
                            <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal"><i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-4">
                                <div class="fw-semibold">Folder: {{ $share_folder_name ?: ($folder->name ?? '-') }}</div>
                                <div class="text-muted fs-7">Share folder access by email or public link. File-level access for shared users is granted via folder share (Fase 4).</div>
                            </div>

                            <div class="mb-6">
                                <label class="form-label">Invite by email (comma separated)</label>
                                <textarea class="form-control form-control-solid" rows="2" wire:model="share_folder_emails" placeholder="user1@company.com, user2@company.com"></textarea>
                                @error('share_folder_emails') <div class="text-danger fs-7 mt-1">{{ $message }}</div> @enderror
                                <div class="row g-2 mt-2">
                                    <div class="col-6">
                                        <select class="form-select form-select-solid" wire:model="share_folder_role">
                                            <option value="Viewer">Viewer</option>
                                            <option value="Editor">Editor</option>
                                            <option value="Preview">Preview</option>
                                            <option value="Download">Download</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <x-datetime-picker wire:model="share_folder_expires_at" placeholder="Expires at (optional)" />
                                    </div>
                                </div>
                                <button type="button" class="btn btn-sm btn-primary mt-3" wire:click="shareFolderByEmail">Send Share</button>
                            </div>

                            <div class="separator my-4"></div>

                            <div>
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <label class="form-label mb-0">Public link</label>
                                    @if($share_folder_by_link)
                                        <span class="badge badge-light-success">Active</span>
                                    @else
                                        <span class="badge badge-light">Not active</span>
                                    @endif
                                </div>
                                <div class="row g-2">
                                    <div class="col-6">
                                        <select class="form-select form-select-solid" wire:model="share_folder_link_role">
                                            <option value="Viewer">Viewer</option>
                                            <option value="Download">Download</option>
                                        </select>
                                    </div>
                                    <div class="col-6">
                                        <x-datetime-picker wire:model="share_folder_link_expires_at" placeholder="Link expiry (optional)" />
                                    </div>
                                </div>
                                <div class="d-flex gap-2 mt-3">
                                    <button type="button" class="btn btn-sm btn-light-primary" wire:click="saveFolderShareLink">Generate / Update Link</button>
                                    @if($share_folder_by_link)
                                        <button type="button" class="btn btn-sm btn-light-danger" wire:click="revokeFolderShareLink">Revoke</button>
                                    @endif
                                </div>
                                @if($share_folder_link_token)
                                    @php
                                        $folderShareUrl = route('public.share.folder', $share_folder_link_token);
                                    @endphp
                                    <div class="mt-3">
                                        <label class="form-label fs-7">Share URL</label>
                                        <div class="input-group input-group-sm">
                                            <input type="text" class="form-control form-control-solid" readonly value="{{ $folderShareUrl }}">
                                            <button class="btn btn-light" type="button" onclick="navigator.clipboard && navigator.clipboard.writeText('{{ $folderShareUrl }}')">Copy</button>
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
                        </div>
                    </div>
                </div>
            </div>

            {{-- Share File Modal --}}
            <div wire:ignore.self class="modal fade" id="kt_modal_folder_share_file" tabindex="-1" aria-hidden="true">
                <div class="modal-dialog modal-dialog-centered mw-650px">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Share "{{ $share_file_name ?: 'File' }}"</h3>
                            <button type="button" class="btn btn-icon btn-sm btn-active-light-primary" data-bs-dismiss="modal">
                                <i class="ki-duotone ki-cross fs-1"><span class="path1"></span><span class="path2"></span></i>
                            </button>
                        </div>
                        <div class="modal-body">
                            @if (session()->has('success'))
                                <div class="alert alert-success py-2 px-3 mb-4">{{ session('success') }}</div>
                            @endif

                            <form wire:submit="shareByEmail" class="mb-6">
                                <h5 class="fw-semibold mb-3">Share by email</h5>
                                <div class="mb-3">
                                    <input type="text" wire:model="share_invited_emails"
                                        class="form-control form-control-solid"
                                        placeholder="user@example.com, other@example.com" />
                                    @error('share_invited_emails')
                                        <div class="text-danger fs-7 mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="row g-3 mb-3">
                                    <div class="col-md-6">
                                        <select wire:model="share_by_email_role" class="form-select form-select-solid">
                                            <option value="Preview">Preview</option>
                                            <option value="Download">Download</option>
                                            <option value="Viewer">Viewer</option>
                                            <option value="Editor">Editor</option>
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <x-datetime-picker wire:model="share_by_email_expires_at" placeholder="Expiration date & time" />
                                    </div>
                                </div>
                                <button type="submit" class="btn btn-primary btn-sm">Send Share Email</button>
                            </form>

                            <hr>

                            <div class="mt-6">
                                <h5 class="fw-semibold mb-3">Share by public link</h5>
                                <div class="row g-3 align-items-center mb-3">
                                    <div class="col-md-4">
                                        <label class="form-check form-switch form-check-custom form-check-solid">
                                            <input wire:model.live="share_by_link" class="form-check-input" type="checkbox" />
                                            <span class="form-check-label">Public link</span>
                                        </label>
                                    </div>
                                    <div class="col-md-4">
                                        <select wire:model.live="share_by_link_role" class="form-select form-select-sm form-select-solid">
                                            <option value="Preview">Preview</option>
                                            <option value="Download">Download</option>
                                        </select>
                                    </div>
                                    <div class="col-md-4">
                                        <x-datetime-picker wire:model.live="share_by_link_expires_at" class="form-control-sm" placeholder="Expiration date & time" />
                                    </div>
                                </div>

                                @if ($share_by_link && ($share_by_link_token || $share_by_link_id))
                                    @php
                                        $folderShareUrl = route('public.share.files', $share_by_link_token ?: $share_by_link_id);
                                    @endphp
                                    <div class="input-group">
                                        <input id="folder_share_link_input" type="text" readonly
                                            class="form-control form-control-solid" value="{{ $folderShareUrl }}" />
                                        <button type="button" class="btn btn-light-primary"
                                            onclick="navigator.clipboard?.writeText(document.getElementById('folder_share_link_input').value); this.textContent='Copied!'; setTimeout(() => this.textContent='Copy Link', 1500);">
                                            Copy Link
                                        </button>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
