<div class="d-flex flex-column flex-column-fluid">
    <div id="kt_app_toolbar" class="app-toolbar py-3 py-lg-6">
        <div id="kt_app_toolbar_container" class="app-container container-xxl d-flex flex-stack">
            <h1 class="page-heading text-gray-900 fw-bold fs-3 my-0">Manage Admins &amp; Roles</h1>
        </div>
    </div>

    <div id="kt_app_content" class="app-content flex-column-fluid">
        <div id="kt_app_content_container" class="app-container container-xxl">
            @if (session()->has('success'))
                <div class="alert alert-success mb-5">{{ session('success') }}</div>
            @endif

            <div class="card mb-6">
                <div class="card-header border-0 pt-6">
                    <h3 class="card-title fw-bold">Create Role</h3>
                </div>
                <div class="card-body pt-0">
                    <form wire:submit="createRole" class="d-flex gap-3">
                        <input type="text" wire:model="newRoleName" class="form-control form-control-solid w-300px"
                            placeholder="e.g. auditor" />
                        <button type="submit" class="btn btn-primary">Add Role</button>
                    </form>
                    @error('newRoleName')
                        <div class="text-danger fs-7 mt-2">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="card mb-6">
                <div class="card-header border-0 pt-6">
                    <h3 class="card-title fw-bold">Role Permissions Matrix</h3>
                </div>
                <div class="card-body pt-0 table-responsive">
                    <table class="table align-middle table-row-dashed fs-7 gy-3">
                        <thead>
                            <tr class="text-start text-muted fw-bold text-uppercase">
                                <th>Role</th>
                                @foreach ($permissions as $perm)
                                    <th class="text-center">{{ $perm->name }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($roles as $role)
                                <tr>
                                    <td class="fw-bold text-gray-800">{{ $role->name }}</td>
                                    @foreach ($permissions as $perm)
                                        <td class="text-center">
                                            <input type="checkbox" class="form-check-input"
                                                wire:click="togglePermission({{ $role->id }}, '{{ $perm->name }}')"
                                                @checked($role->hasPermissionTo($perm->name)) />
                                        </td>
                                    @endforeach
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <div class="card-header border-0 pt-6">
                    <h3 class="card-title fw-bold">User Role Assignment</h3>
                </div>
                <div class="card-body pt-0 table-responsive">
                    <table class="table align-middle table-row-dashed fs-6 gy-4">
                        <thead>
                            <tr class="text-start text-muted fw-bold fs-7 text-uppercase">
                                <th>Name</th>
                                <th>Email</th>
                                <th class="w-200px">Role</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($users as $user)
                                <tr>
                                    <td class="fw-semibold">{{ $user->name }}</td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        <select class="form-select form-select-sm form-select-solid"
                                            wire:change="assignRole('{{ $user->id }}', $event.target.value)">
                                            <option value="">No role</option>
                                            @foreach ($roles as $role)
                                                <option value="{{ $role->name }}" @selected($user->hasRole($role->name))>
                                                    {{ $role->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
