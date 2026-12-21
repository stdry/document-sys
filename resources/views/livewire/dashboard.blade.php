<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
            <div class="page-title d-flex flex-column justify-content-center flex-wrap me-3">
                <h1 class="page-heading text-gray-900 fw-bold fs-3 my-0">Dashboard</h1>
                <span class="text-muted fs-7 fw-semibold mt-1">Overview of documents, workflows, storage, and activity</span>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('folder.index') }}" class="btn btn-sm btn-primary">
                    <i class="ki-duotone ki-folder fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>
                    Browse Documents
                </a>
                <a href="{{ route('search') }}" class="btn btn-sm btn-light-primary">
                    <i class="ki-duotone ki-magnifier fs-4 me-1"><span class="path1"></span><span class="path2"></span></i>
                    Search
                </a>
            </div>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">

            {{-- Primary KPI Cards --}}
            <div class="row g-5 g-xl-6 mb-6">
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('folder.index') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="text-gray-600 fw-semibold fs-6">Total Files</span>
                                <span class="symbol symbol-40px">
                                    <span class="symbol-label bg-light-primary">
                                        <i class="ki-duotone ki-document fs-2 text-primary"><span class="path1"></span><span class="path2"></span></i>
                                    </span>
                                </span>
                            </div>
                            <div>
                                <div class="fs-2hx fw-bold text-gray-900">{{ number_format($all_files ?? 0) }}</div>
                                <div class="text-muted fs-7 mt-1">View all documents &rarr;</div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('my-tasks') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="text-gray-600 fw-semibold fs-6">Pending Workflows</span>
                                <span class="symbol symbol-40px">
                                    <span class="symbol-label bg-light-warning">
                                        <i class="ki-duotone ki-time fs-2 text-warning"><span class="path1"></span><span class="path2"></span></i>
                                    </span>
                                </span>
                            </div>
                            <div>
                                <div class="fs-2hx fw-bold text-gray-900">{{ number_format($workflow ?? 0) }}</div>
                                <div class="text-muted fs-7 mt-1">Open My Tasks &rarr;</div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('my-tasks') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="text-gray-600 fw-semibold fs-6">Overdue Tasks</span>
                                <span class="symbol symbol-40px">
                                    <span class="symbol-label bg-light-danger">
                                        <i class="ki-duotone ki-information-5 fs-2 text-danger"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                    </span>
                                </span>
                            </div>
                            <div>
                                <div class="fs-2hx fw-bold text-gray-900">{{ number_format($overdueTasks ?? 0) }}</div>
                                <div class="text-muted fs-7 mt-1">Review overdue tasks &rarr;</div>
                            </div>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('folder.index') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body d-flex flex-column justify-content-between">
                            <div class="d-flex align-items-center justify-content-between mb-3">
                                <span class="text-gray-600 fw-semibold fs-6">Storage Used</span>
                                <span class="symbol symbol-40px">
                                    <span class="symbol-label bg-light-info">
                                        <i class="ki-duotone ki-cloud-change fs-2 text-info"><span class="path1"></span><span class="path2"></span><span class="path3"></span></i>
                                    </span>
                                </span>
                            </div>
                            <div>
                                <div class="fs-2hx fw-bold text-gray-900">{{ $totalStorage ?? '0 B' }}</div>
                                <div class="text-muted fs-7 mt-1">Manage files &rarr;</div>
                            </div>
                        </div>
                    </a>
                </div>
            </div>

            {{-- Secondary KPI Cards --}}
            <div class="row g-5 g-xl-6 mb-6">
                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('account.access.overview') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body py-5 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted fw-semibold fs-7">Active Public Links</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ number_format($activePublicLinks ?? 0) }}</div>
                            </div>
                            <span class="badge badge-light-primary">Manage &rarr;</span>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('search') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body py-5 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted fw-semibold fs-7">Retention (&lt; 30 days)</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ number_format($retention ?? 0) }}</div>
                            </div>
                            <span class="badge badge-light-warning">Review &rarr;</span>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('search') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body py-5 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted fw-semibold fs-7">Due Soon (&lt; 30 days)</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ number_format($due_date ?? 0) }}</div>
                            </div>
                            <span class="badge badge-light-info">View &rarr;</span>
                        </div>
                    </a>
                </div>

                <div class="col-sm-6 col-xl-3">
                    <a href="{{ route('audit-log') }}" class="card card-flush h-100 hover-elevate-up text-decoration-none">
                        <div class="card-body py-5 d-flex align-items-center justify-content-between">
                            <div>
                                <div class="text-muted fw-semibold fs-7">Duplicated Files</div>
                                <div class="fs-2 fw-bold text-gray-900">{{ number_format($duplicate ?? 0) }}</div>
                            </div>
                            <span class="badge badge-light-success">Audit &rarr;</span>
                        </div>
                    </a>
                </div>
            </div>

            {{-- Recent Activity --}}
            <div class="card card-flush">
                <div class="card-header pt-6 border-0">
                    <h3 class="card-title fw-bold text-gray-900">Recent Activity</h3>
                    @can('audit.view')
                        <div class="card-toolbar">
                            <a href="{{ route('audit-log') }}" class="btn btn-sm btn-light-primary">View All Logs</a>
                        </div>
                    @endcan
                </div>
                <div class="card-body pt-2">
                    <div class="table-responsive">
                        <table class="table align-middle table-row-dashed fs-6 gy-4 mb-0">
                            <thead>
                                <tr class="text-start text-muted fw-bold fs-7 text-uppercase gs-0">
                                    <th class="min-w-150px">Time</th>
                                    <th>Activity</th>
                                    <th class="text-end min-w-100px">Action</th>
                                </tr>
                            </thead>
                            <tbody class="fw-semibold text-gray-700">
                                @forelse ($recentActivities ?? [] as $act)
                                    <tr>
                                        <td class="text-muted fs-7">
                                            {{ optional($act->created_at)->format('d M Y, H:i') }}
                                        </td>
                                        <td>{!! strip_tags((string) $act->activity) !!}</td>
                                        <td class="text-end">
                                            @if ($act->file_id)
                                                <a href="{{ route('file.index', ['uuid' => $act->file_id]) }}"
                                                    class="btn btn-sm btn-light">Open File</a>
                                            @elseif ($act->folder_id)
                                                <a href="{{ route('folder.index', ['uuid' => $act->folder_id]) }}"
                                                    class="btn btn-sm btn-light">Open Folder</a>
                                            @else
                                                <span class="text-muted fs-8">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-10">No recent activity yet.</td>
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
