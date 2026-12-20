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
                <div class="card-header pt-8">

                    <div class="card-title">
                        <div class="d-flex align-items-center position-relative my-1">
                            <i class="ki-duotone ki-magnifier fs-1 position-absolute ms-6">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" data-kt-filemanager-table-filter="search"
                                class="form-control form-control-solid w-250px ps-15"
                                placeholder="Search Files & Folders" />

                        </div>
                    </div>

                    <div class="card-toolbar">
                        <div class="d-flex justify-content-end align-items-center" data-kt-filemanager-table-toolbar="base">
                            <div class="btn-group me-3" role="group" aria-label="View mode">
                                <button type="button" wire:click="setViewMode('list')"
                                    class="btn btn-sm {{ $viewMode === 'list' ? 'btn-primary' : 'btn-light-primary' }}">List</button>
                                <button type="button" wire:click="setViewMode('grid')"
                                    class="btn btn-sm {{ $viewMode === 'grid' ? 'btn-primary' : 'btn-light-primary' }}">Grid</button>
                            </div>
                            <button type="button" class="btn btn-sm btn-light-primary me-3" {{-- id="kt_file_manager_new_folder" --}}
                                data-bs-toggle="modal" data-bs-target="#kt_file_manager_new_folder">
                                <i class="ki-solid ki-add-folder fs-2"></i>
                                <span class="path1"></span>
                                <span class="path2"></span>
                                </i>New Folder</button>

                            <button type="button" class="btn btn-sm btn-primary me-3"
                                wire:click="updateUploadFiles('Yes')">
                                <i class="ki-solid ki-folder-up fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>Upload Files
                            </button>
                            {{-- <button type="button" class="btn btn-sm btn-primary me-3" data-bs-toggle="modal"
                                data-bs-target="#kt_modal_upload">
                                <i class="ki-solid ki-folder-up fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>Upload Files</button> --}}

                            <div>
                                <button class="btn btn-sm btn-light-primary" data-kt-menu-trigger="click"
                                    data-kt-menu-placement="bottom-end">
                                    <i class="ki-solid ki-filter fs-2">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>Filter</button>

                                <div class="menu menu-sub menu-sub-dropdown w-250px w-md-300px" data-kt-menu="true"
                                    id="kt_menu_6678170cdb832">
                                    <div class="px-7 py-5">
                                        <div class="fs-5 text-gray-900 fw-bold">Filter Options</div>
                                    </div>
                                    <div class="separator border-gray-200"></div>


                                    {{-- {!! Form::model(request()->all(), [
                                        'method' => 'get',
                                        'class' => 'form-inline visible hidden-xs',
                                        'id' => 'filterForm',
                                    ]) !!} --}}

                                    <div class="px-7 py-5">
                                        <div class="mb-10">
                                            <span class="form-label fw-semibold d-block">Status:</span>

                                            <div class="form-group">
                                                {{-- {!! Form::select(
                                                    'status',
                                                    [
                                                        '0' => 'ALL',
                                                        config('constants.STATUS.PENDING') => config('constants.STATUS.PENDING'),
                                                        config('constants.STATUS.APPROVED') => config('constants.STATUS.APPROVED'),
                                                        config('constants.STATUS.REJECT') => config('constants.STATUS.REJECT'),
                                                    ],
                                                    null,
                                                    ['class' => 'form-control input-sm', 'id' => 'status'],
                                                ) !!} --}}
                                            </div>
                                        </div>
                                        <div class="mb-10">
                                            <label for="tags" class="form-label fw-semibold">Tags:</label>

                                            <div class="form-group">
                                                <select class="form-control select2 input-sm" name="tags[]"
                                                    id="tags"
                                                    data-placeholder="Choose {{ config('settings.tags_label_singular') }}"
                                                    multiple>
                                                    @foreach ($tags as $tag)
                                                        @canany(['read files', 'read files in tag ' . $tag->id])
                                                            <option value="{{ $tag->id }}"
                                                                {{ in_array($tag->id, request('tags', [])) ? 'selected' : '' }}>
                                                                {{ $tag->name }}</option>
                                                        @endcanany
                                                    @endforeach
                                                </select>
                                            </div>
                                        </div>

                                        <div class="d-flex justify-content-end">
                                            <button type="reset"
                                                class="btn btn-sm btn-light btn-active-light-primary me-2"
                                                data-kt-menu-dismiss="true">Reset</button>
                                            <button type="submit" class="btn btn-sm btn-primary"
                                                data-kt-menu-dismiss="true">Apply</button>
                                        </div>

                                        {{-- {!! Form::close() !!} --}}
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
                    <div class="d-flex flex-stack mt-8 mb-8">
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
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" wire:click="setSort('name')" class="btn btn-sm btn-light">
                                Name {{ $sortBy === 'name' ? ($sortDir === 'asc' ? '↑' : '↓') : '' }}
                            </button>
                            <button type="button" wire:click="setSort('updated_at')" class="btn btn-sm btn-light">
                                Modified {{ $sortBy === 'updated_at' ? ($sortDir === 'asc' ? '↑' : '↓') : '' }}
                            </button>
                            <div class="badge badge-lg badge-primary">
                                <span id="kt_file_manager_items_counter">{{ $countData }} items</span>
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
                    <table id="kt_file_manager_list" data-kt-filemanager-table="folders"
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
                                <th class="min-w-250px">Name</th>
                                <th class="min-w-10px">Tags</th>
                                <th class="min-w-125px">Last Modified</th>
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
                                    <td data-order="{{ $fd->id }}">
                                        <div class="d-flex align-items-center">

                                            <a href="{{ route('folder.index') }}?uuid={{ $fd->id }}"
                                                class="text-gray-800 text-hover-primary">
                                                <span class="icon-wrapper">
                                                    @if (empty($fd->approval_status))
                                                        <i class="fas fa-folder fs-2x text-grey me-4"
                                                            title=""></i>
                                                    @elseif ($fd->approval_status == 'Approved')
                                                        <i class="fas fa-folder fs-2x text-success me-4"
                                                            title="Approved"></i>
                                                    @elseif ($fd->approval_status == 'Rejected')
                                                        <i class="fas fa-folder fs-2x text-danger me-4"
                                                            title="Rejected"></i>
                                                    @else
                                                        <i class="fas fa-folder fs-2x text-warning me-4"
                                                            title="Waiting Approval"></i>
                                                    @endif
                                                </span>
                                            </a>
                                            <a href="{{ route('folder.index') }}?uuid={{ $fd->id }}"
                                                class="text-gray-800 text-hover-primary">
                                                {{ $fd->name }}
                                                {{-- @if ($fd->approval_status == 'Waiting Approval')
                                                    <i class="fas fa-check-circle text-warning"></i>
                                                @elseif ($fd->approval_status == 'Approved')
                                                    <i class="fas fa-check-circle text-primary"></i>
                                                @elseif ($fd->approval_status == 'Rejected')
                                                    <i class="fas fa-check-circle text-danger"></i>
                                                @endif --}}
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        {{-- <div class="badge badge-light-success">Completed</div> --}}
                                    </td>
                                    <td>{{ formatDateID($fd->updated_at) }}</td>
                                    <td class="text-end" data-kt-filemanager-table="action_dropdown">
                                        <div class="d-flex justify-content-end">
                                            <div class="ms-2">
                                                <button type="button"
                                                    disabled
                                                    title="Share (available on files)"
                                                    class="btn btn-sm btn-icon btn-light">
                                                    <i class="fas fa-share fs-5 m-0"></i>
                                                </button>
                                            </div>
                                            <div class="ms-2">
                                                <button type="button"
                                                    class="btn btn-sm btn-icon btn-light btn-active-light-primary me-2"
                                                    data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                                    <i class="fas fa-gear fs-5 m-0"></i>
                                                </button>
                                                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-150px py-4"
                                                    data-kt-menu="true">
                                                    <div class="menu-item px-3">
                                                        <a href="#" class="menu-link px-3">Modify</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a wire:click="setModalFolderId('{{ $fd->id }}')"
                                                            href="#" data-bs-toggle="modal"
                                                            data-bs-target="#modal_retention"
                                                            class="menu-link px-3">Retention</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a wire:click="setModalFolderId('{{ $fd->id }}')"
                                                            href="#" data-bs-toggle="modal"
                                                            data-bs-target="#kt_modal_automate_approval"
                                                            {{-- onclick="setFolderId('{{ $folder->id }}')" --}} class="menu-link px-3">Workflow</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a href="#" class="menu-link px-3 text-muted">Share (files only)</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a href="#" class="menu-link px-3">Duplicate</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a href="#" class="menu-link text-danger px-3"
                                                            data-kt-filemanager-table-filter="delete_row">Delete</a>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="ms-2" data-kt-filemanger-table="copy_link">
                                                <button type="button"
                                                    class="btn btn-sm btn-icon btn-light btn-active-light-primary">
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
                                            <input id="check_file_{{ $fl->id }}" class="form-check-input"
                                                type="checkbox" name="check_file_{{ $fl->id }}"
                                                wire:model.live="itemSelected"
                                                value="{{ $fl->id }}" />
                                        </div>
                                    </td>
                                    <td data-order="{{ $fl->id }}">
                                        <div class="d-flex align-items-center">
                                            <a href="{{ route('file.index') }}?uuid={{ $fl->id }}">
                                                <span class="icon-wrapper">
                                                    {{-- <i class="fas fa-file fs-2x text-grey me-4"></i> --}}
                                                    @if (empty($fl->approval_status))
                                                        <i class="fas fa-file fs-2x text-grey me-4"
                                                            title=""></i>
                                                    @elseif ($fl->approval_status == 'Approved')
                                                        <i class="fas fa-file fs-2x text-success me-4"
                                                            title="Approved"></i>
                                                    @elseif ($fl->approval_status == 'Rejected')
                                                        <i class="fas fa-file fs-2x text-danger me-4"
                                                            title="Rejected"></i>
                                                    @else
                                                        <i class="fas fa-file fs-2x text-warning me-4"
                                                            title="Waiting Approval"></i>
                                                    @endif
                                                </span>
                                            </a>
                                            <a href="{{ route('file.index') }}?uuid={{ $fl->id }}"
                                                class="text-gray-800 text-hover-primary">
                                                {{ $fl->name }}
                                                {{-- .{{ $fl->attachment->file_type }} --}}
                                            </a>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="badge badge-light-success">Document</div>
                                    </td>
                                    <td>{{ formatDateID($fl->updated_at) }}</td>
                                    <td class="text-end" data-kt-filemanager-table="action_dropdown">
                                        <div class="d-flex justify-content-end">
                                            <div class="ms-2">
                                                <button type="button"
                                                    wire:click="openShareModal('{{ $fl->id }}')"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#kt_modal_folder_share_file"
                                                    title="Share"
                                                    class="btn btn-sm btn-icon btn-light btn-active-light-primary">
                                                    <i class="fas fa-share fs-5 m-0"></i>
                                                </button>
                                            </div>
                                            <div class="ms-2">
                                                <button type="button"
                                                    class="btn btn-sm btn-icon btn-light btn-active-light-primary me-2"
                                                    data-kt-menu-trigger="click" data-kt-menu-placement="bottom-end">
                                                    <i class="fas fa-gear fs-5 m-0"></i>
                                                </button>
                                                <div class="menu menu-sub menu-sub-dropdown menu-column menu-rounded menu-gray-600 menu-state-bg-light-primary fw-semibold fs-7 w-150px py-4"
                                                    data-kt-menu="true">
                                                    <div class="menu-item px-3">
                                                        <a href="#" class="menu-link px-3">Edit Metadata</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a href="#" class="menu-link px-3">Edit in ..</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a wire:click="setModalFileId('{{ $fl->id }}')"
                                                            href="#" data-bs-toggle="modal"
                                                            data-bs-target="#modal_retention"
                                                            class="menu-link px-3">Retention</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a wire:click="openShareModal('{{ $fl->id }}')"
                                                            href="#" data-bs-toggle="modal"
                                                            data-bs-target="#kt_modal_folder_share_file"
                                                            class="menu-link px-3">Share</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a wire:click="setModalFileId('{{ $fl->id }}')"
                                                            href="#" data-bs-toggle="modal"
                                                            data-bs-target="#kt_modal_duplicate_file_to_folder"
                                                            {{-- wire:click="duplicateFile" --}} class="menu-link px-3">Duplicate</a>
                                                    </div>
                                                    <div class="menu-item px-3">
                                                        <a wire:click="del_file('{{ $fl->id }}')"
                                                            class="menu-link text-danger px-3">Delete</a>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="ms-2" data-kt-filemanger-table="copy_link">
                                                <button type="button"
                                                    class="btn btn-sm btn-icon btn-light btn-active-light-primary">
                                                    <i class="fas fa-download fs-5 m-0"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach

                        </tbody>
                    </table>
                    @endif
                </div>
            </div>

            {{-- Automated Workflow --}}
            <div wire:ignore.self class="modal fade" id="kt_modal_automate_approval" tabindex="-1"
                aria-hidden="true">
                <div class="modal-dialog">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h3 class="modal-title">Automate Approval Workflow</h3>

                            <div class="btn btn-icon btn-sm btn-active-light-primary ms-2" data-bs-dismiss="modal"
                                aria-label="Close">
                                <i class="ki-duotone ki-cross fs-1">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                            </div>
                        </div>

                        <form wire:submit="automated_workflow_store">

                            <div class="modal-body">

                                <div class="mb-10">
                                    <div class="mb-3">
                                        <div class="fs-7 fw-semibold text-muted">Automatically sends any file uploaded
                                            to
                                            this folder to a predefined approval or e-signing workflow.</div>
                                    </div>
                                    <div class="fv-row">
                                        <div class="btn-group w-100" data-kt-buttons="true"
                                            data-kt-buttons-target="[data-kt-button]">
                                            <label class="btn btn-outline btn-active-success btn-color-muted active"
                                                data-kt-button="true">
                                                <input class="btn-check resolution_status_radio" type="radio"
                                                    wire:model.live="resolution_status" checked="checked"
                                                    value="Auto" />Auto
                                                (inherit)
                                            </label>
                                            <label class="btn btn-outline btn-active-success btn-color-muted"
                                                data-kt-button="true">
                                                <input class="btn-check resolution_status_radio" type="radio"
                                                    wire:model.live="resolution_status" value="Active" />Active
                                            </label>
                                            <label class="btn btn-outline btn-active-success btn-color-muted"
                                                data-kt-button="true">
                                                <input class="btn-check resolution_status_radio" type="radio"
                                                    wire:model.live="resolution_status" value="Inactive" />Inactive
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                @if ($resolution_status == 'Active')
                                    <div class="d-flex flex-column mb-5 fv-row">
                                        <label class="fs-5 fw-semibold mb-2">Resolution</label>
                                        <textarea class="form-control" rows="3" wire:model="approval_resolution" placeholder=""></textarea>
                                    </div>

                                    <div class="d-flex flex-column fv-row">
                                        <h4 class="fs-5 fw-semibold text-gray-800">By emails</h4>
                                        <div class="d-flex flex-column mb-10 fv-row">

                                            <input type="text" class="form-control"
                                                wire:model="approval_invited_emails" required
                                                {{ $approval_group ? 'disabled' : '' }} />
                                            {{-- <select wire:model="email" id="share_to_email" data-control="select2"
                                                data-hide-search="true" data-placeholder="Select a email..."
                                                class="form-select">
                                                <option value="">Select a Email...</option>
                                                <option value="hubungi.yogi@gmail.com">hubungi.yogi@gmail.com</option>
                                                <option value="noreply.dev.std@gmail.com">noreply.dev.std@gmail.com
                                                </option>
                                                <option value="1">a@company.com</option>
                                                <option value="2">b@company.com</option>
                                                <option value="3">c@company.com</option>
                                                <option value="4">d@company.com</option>
                                            </select> --}}
                                        </div>
                                    </div>


                                    <div class="d-flex flex-column fv-row">
                                        <h4 class="fs-5 fw-semibold text-gray-800">By user group</h4>
                                        <div class="d-flex flex-column mb-10 fv-row">
                                            <select wire:model.live="approval_group" name="user_group"
                                                id="approval_group" class="form-select form-select-solid">
                                                <option value="">User group</option>
                                                @foreach ($user_groups as $group)
                                                    <option value="{{ $group->id }}">{{ $group->name }}</option>
                                                @endforeach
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
                                        <input wire:model="retention_date_end" type="datetime-local"
                                            id="retention_date_end" class="form-control" required />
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
                                        <input type="datetime-local" wire:model="share_by_email_expires_at"
                                            class="form-control form-control-solid" />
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
                                        <input type="datetime-local" wire:model.live="share_by_link_expires_at"
                                            class="form-control form-control-sm form-control-solid" />
                                    </div>
                                </div>

                                @if ($share_by_link && ($share_by_link_token || $share_by_link_id))
                                    @php($folderShareUrl = route('public.share.files', $share_by_link_token ?: $share_by_link_id))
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
