<div class="d-flex flex-column flex-column-fluid">

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            <div class="card card-flush pb-0 bgi-position-y-center bgi-no-repeat mb-10"
                style="background-size: auto calc(100% + 10rem); background-position-x: 100%; background-image: url('{{ asset('metronic_8.2.6/media/illustrations/sketchy-1/4.png') }}')">
                <div class="card-header pt-10">
                    <div class="d-flex align-items-center">
                        <div class="d-flex flex-column">
                            <h2 class="mb-1">Audit Log</h2>
                            <div class="text-muted fw-bold">
                                <a>Total records</a>
                                <span class="mx-3">|</span>{{ is_countable($logs) ? count($logs) : 0 }} items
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

                    <div class="card-title w-100 w-md-auto">
                        <div class="d-flex align-items-center position-relative my-1 w-100 w-md-auto">
                            <i class="ki-duotone ki-magnifier fs-1 position-absolute ms-6">
                                <span class="path1"></span>
                                <span class="path2"></span>
                            </i>
                            <input type="text" wire:model.live.debounce.300ms="filterQuery"
                                class="form-control form-control-solid w-100 w-md-250px ps-15" placeholder="Search Logs" />
                        </div>
                    </div>

                    <div class="card-toolbar w-100 w-md-auto">
                        <div class="d-flex justify-content-start justify-content-md-end flex-wrap gap-2" data-kt-filemanager-table-toolbar="base">
                            <div>
                                <button class="btn btn-sm btn-light-primary me-3" data-kt-menu-trigger="click"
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
                                        <div class="mb-5">
                                            <label for="audit_filter_query" class="form-label fw-semibold">Keyword:</label>
                                            <input type="text" wire:model="filterQuery" id="audit_filter_query"
                                                class="form-control form-control-sm form-control-solid"
                                                placeholder="Search activity..." />
                                        </div>
                                        <div class="mb-5">
                                            <label for="audit_filter_user" class="form-label fw-semibold">User:</label>
                                            <select wire:model="filterUser" id="audit_filter_user" class="form-select form-select-sm form-select-solid">
                                                <option value="">All users</option>
                                                @foreach ($users as $user)
                                                    <option value="{{ $user->id }}">{{ $user->name ?: $user->email }} ({{ $user->email }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="mb-5">
                                            <label class="form-label fw-semibold">From Date:</label>
                                            <x-date-picker wire:model="filterDateFrom" class="form-control-sm" placeholder="Start date" />
                                        </div>
                                        <div class="mb-6">
                                            <label class="form-label fw-semibold">To Date:</label>
                                            <x-date-picker wire:model="filterDateTo" class="form-control-sm" placeholder="End date" />
                                        </div>

                                        <div class="d-flex justify-content-end gap-2">
                                            <button type="button" wire:click="resetFilters"
                                                class="btn btn-sm btn-light btn-active-light-primary"
                                                data-kt-menu-dismiss="true">Reset</button>
                                            <button type="button" wire:click="applyFilters"
                                                class="btn btn-sm btn-primary"
                                                data-kt-menu-dismiss="true">Apply</button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <button type="button" wire:click="exportCsv" class="btn btn-sm btn-primary">
                                <i class="ki-solid ki-folder-down fs-2">
                                    <span class="path1"></span>
                                    <span class="path2"></span>
                                </i>Download Logs
                            </button>
                        </div>
                    </div>

                </div>

                <div class="card-body">

                    <div class="table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-5">
                        <thead>
                            <tr class="text-start text-gray-500 fw-bold fs-7 text-uppercase gs-0">
                                <th class="min-w-100px pe-2">Time</th>
                                <th class="min-w-100px">User</th>
                                <th class="min-w-10px">Object Type</th>
                                {{-- <th class="min-w-10px">Object</th> --}}
                                <th class="min-w-250px">Action</th>
                            </tr>
                        </thead>

                        <tbody class="fw-semibold text-gray-600">

                            @forelse ($logs as $log)
                                <tr>
                                    <td>{{ formatDateTime($log->created_at) }}</td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="text-gray-800">{{ $log->createdBy->name ?? '-' }}</span>
                                            <span class="text-muted fs-7">{{ $log->createdBy->email ?? '-' }}</span>
                                        </div>
                                    </td>
                                    <td>
                                        @if (isset($log->folder_id))
                                            Folder
                                        @elseif (isset($log->created_by))
                                            User
                                        @else
                                            File
                                        @endif
                                    </td>
                                    {{-- <td>
                                        @if (isset($log->folder_id))
                                            Folder
                                        @else
                                            File
                                        @endif
                                    </td> --}}
                                    <td class="text-sm">{!! $log->activity !!}</td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="4" class="text-center text-muted py-10">No audit logs found.</td>
                                </tr>
                            @endforelse

                        </tbody>
                    </table>
                    </div>
                </div>
            </div>

        </div>
    </div>
</div>
