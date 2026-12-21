<div class="d-flex flex-column flex-column-fluid" x-data="{ isUploading: false, progress: 0, loading: false }">

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="card mb-7">
                <div class="card-body">

                    @if ($search_on == 'ocr')
                        <div>
                            <div class="row g-8 mb-8">
                                <div class="col-xxl-12">
                                    <label class="fs-6 form-label fw-bold text-gray-900">OCR Search</label>
                                    <div class="dropzone"
                                        x-on:livewire-upload-start="[isUploading = true, loading = true]"
                                        x-on:livewire-upload-finish="isUploading = false"
                                        x-on:livewire-upload-error  ="isUploading = false"
                                        x-on:livewire-upload-progress="progress = $event.detail.progress">

                                        <input type="file" class="form-control" id="upload_file"
                                            wire:model.live="upload_file" />

                                        <!-- Progress Bar -->
                                        <div x-show="isUploading">
                                            <progress max="100" x-bind:value="progress"></progress>
                                        </div>
                                    </div>

                                    <!-- Spinner -->
                                    @if ($loading)
                                        <div x-show='loading'>
                                            <div
                                                class="spinner spinner-track spinner-primary spinner-lg mt-5 spinner-right ps-20">
                                                <span>Searching . . .</span>
                                            </div>
                                        </div>
                                    @endif

                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="d-flex flex-column flex-md-row align-items-stretch align-items-md-center gap-3">
                        @if ($search_on != 'ocr')
                            <div class="position-relative w-100 w-md-400px">
                                <i
                                    class="ki-duotone ki-magnifier fs-3 text-gray-500 position-absolute top-50 translate-middle ms-6">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>
                                <input wire:model.live="query" type="text"
                                    class="form-control form-control-solid ps-10" placeholder="Search" />
                            </div>
                        @endif

                        <div class="d-flex align-items-center flex-wrap gap-2">
                            @if ($search_on != 'ocr')
                                <button wire:click="setTables" class="btn btn-primary">Search term</button>
                            @endif
                            <button wire:click="advancedSearch" class="btn btn-link px-0 px-md-2">Advanced
                                Search</button>
                        </div>
                    </div>

                    @if ($advanced_search)
                        <div>
                            <div class="separator separator-dashed mt-7 mb-6"></div>
                            <div class="row g-5">
                                <div class="col-md-4">
                                    <label class="fs-6 form-label fw-bold text-gray-900">Folder</label>
                                    <select wire:model="filter_folder" class="form-select form-select-solid">
                                        <option value="">All Folders</option>
                                        @foreach ($all_folders as $fda)
                                            <option value="{{ $fda->id }}">{{ $fda->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <label class="fs-6 form-label fw-bold text-gray-900">Date Start</label>
                                    <x-date-picker wire:model="filter_date_start" placeholder="Start date" />
                                </div>
                                <div class="col-md-4">
                                    <label class="fs-6 form-label fw-bold text-gray-900">Date End</label>
                                    <x-date-picker wire:model="filter_date_end" placeholder="End date" />
                                </div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 mt-6">
                                <button type="button" wire:click="resetFilters" class="btn btn-light">
                                    Reset
                                </button>
                                <button type="button" wire:click="setTables" class="btn btn-primary">
                                    Apply Filters
                                </button>
                            </div>
                        </div>
                    @endif

                </div>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-4 pb-5">
                <div class="d-flex align-items-center">
                    <h3 class="fw-bold mb-0">{{ $count }} Items Found</h3>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-4">
                    @foreach (['all' => 'All', 'file_name' => 'File name', 'folder_name' => 'Folder name', 'metadata' => 'Metadata', 'content' => 'Content', 'ocr' => 'OCR', 'notes' => 'Notes'] as $val => $label)
                        <label class="form-check form-check-sm form-check-custom form-check-solid cursor-pointer mb-0">
                            <input class="form-check-input" type="radio" wire:model.live="search_on"
                                value="{{ $val }}">
                            <span class="form-check-label text-gray-700 fw-semibold ms-2">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>

            <div class="tab-content">
                <div class="card card-flush">
                    <div class="card-body pt-0">
                        <div class="table-responsive">
                            <div class="table-responsive">
                            <table class="table align-middle table-row-dashed fs-6 gy-5">
                                <thead>
                                    <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0 align-middle">
                                        <th class="min-w-250px">
                                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2 gap-sm-3">
                                                <span>Name</span>
                                                <select wire:model.live="sort_by_name"
                                                    class="form-select form-select-sm form-select-solid w-100px">
                                                    <option value="ASC">ASC</option>
                                                    <option value="DESC">DESC</option>
                                                </select>
                                            </div>
                                        </th>
                                        <th class="min-w-100px">Type</th>
                                        <th class="min-w-160px">
                                            <div class="d-flex flex-column flex-sm-row align-items-sm-center gap-2 gap-sm-3">
                                                <span>Date</span>
                                                <select wire:model.live="sort_by_date"
                                                    class="form-select form-select-sm form-select-solid w-100px">
                                                    <option value="ASC">ASC</option>
                                                    <option value="DESC">DESC</option>
                                                </select>
                                            </div>
                                        </th>
                                        <th class="min-w-125px">Last Modified</th>
                                    </tr>
                                </thead>

                                <tbody class="fw-semibold text-gray-600">

                                    @foreach ($folders as $fd)
                                        <tr>
                                            {{-- <td>
                                                <div
                                                    class="form-check form-check-sm form-check-custom form-check-solid">
                                                    <input class="form-check-input" type="checkbox" value="1" />
                                                </div>
                                            </td> --}}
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
                                                    </a>
                                                </div>
                                                <ul
                                                    class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                                                    @foreach ($fd->joinAncestors()->reverse() as $ancestor)
                                                        <li class="breadcrumb-item text-muted">
                                                            <a href="{{ route('folder.index') }}?uuid={{ $ancestor->id }}""
                                                                class="text-muted text-hover-primary">{{ $ancestor->name }}</a>
                                                        </li>
                                                        @if ($ancestor->name != $fd->name)
                                                            <li class="breadcrumb-item">></li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                            </td>
                                            <td>{{ formatDateID($fd->created_at) }}</td>
                                            <td>{{ formatDateID($fd->updated_at) }}</td>
                                        </tr>
                                    @endforeach

                                    @foreach ($files as $fl)
                                        <tr>
                                            {{-- <td>
                                                <div
                                                    class="form-check form-check-sm form-check-custom form-check-solid">
                                                    <input id="check_file_{{ $fl->id }}"
                                                        class="form-check-input" type="checkbox"
                                                        name="check_file_{{ $fl->id }}"
                                                        value="{{ $fl->id }}" />
                                                </div>
                                            </td> --}}
                                            <td data-order="{{ $fl->id }}">
                                                <div class="d-flex align-items-center">
                                                    <a href="{{ route('file.index') }}?uuid={{ $fl->id }}">
                                                        <span class="icon-wrapper">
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
                                                    </a>
                                                </div>

                                                <ul
                                                    class="breadcrumb breadcrumb-separatorless fw-semibold fs-7 my-0 pt-1">
                                                    @foreach ($fl->folder->joinAncestors()->reverse() as $ancestor)
                                                        <li class="breadcrumb-item text-muted">
                                                            <a href="{{ route('folder.index') }}?uuid={{ $ancestor->id }}""
                                                                class="text-muted text-hover-primary">{{ $ancestor->name }}</a>
                                                        </li>
                                                        @if ($ancestor->name != $fl->folder->joinAncestors()->reverse()->last()->name)
                                                            <li class="breadcrumb-item">></li>
                                                        @endif
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                <div class="badge badge-light-success">Document</div>
                                            </td>
                                            <td>{{ formatDateID($fl->created_at) }}</td>
                                            <td>{{ formatDateID($fl->updated_at) }}</td>
                                        </tr>
                                    @endforeach

                                </tbody>
                            </table>
                        </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
