@extends('admin.layout')

@section('title', 'User Management')

@section('style')
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        .user-management-card {
            background: #ffffff;
            border-radius: 12px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
        }

        .user-table {
            border-collapse: separate;
            border-spacing: 0 8px;
        }

        .user-table thead th {
            background: #f8f9fa;
            border: none;
            padding: 12px 15px;
            font-weight: 600;
        }

        .user-table tbody tr {
            background: #fff;
            border-radius: 8px;
            box-shadow: 0 2px 4px rgba(0, 0, 0, 0.05);
            transition: transform 0.2s ease;
        }

        .user-table tbody tr:hover {
            transform: translateY(-2px);
        }

        .status-badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            transition: all 0.2s ease;
        }

        .search-input-container {
            position: relative;
            max-width: 300px;
        }

        .search-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #6c757d;
        }

        .pagination-wrapper {
            display: flex;
            justify-content: flex-end;
            margin-top: 20px;
        }
    </style>
@endsection

@section('body')
    <div class="container-fluid p-4">
        <div class="user-management-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h5 class="mb-0 fw-bold text-primary">
                    <i class="fas fa-user me-2"></i> User Management
                </h5>
                <div class="search-input-container">
                    <input type="text" id="search" class="form-control ps-35" placeholder="Search users..."
                        aria-label="Search">
                </div>
            </div>

            @if ($users->isEmpty())
                <div class="alert alert-info text-center">
                    <i class="fas fa-info-circle me-2"></i>No users found in the system
                </div>
            @else
                <div class="table-responsive">
                    <table class="user-table table table-hover align-middle">
                        <thead>
                            <tr>
                                <th scope="col">User</th>
                                <th scope="col">Email</th>
                                <th scope="col">Status</th>
                                <th scope="col">Verified</th>
                                <th scope="col">Joined</th>
                                <th scope="col">Actions</th>
                            </tr>
                        </thead>
                        <tbody id="userTableBody">
                            @foreach ($users as $user)
                                <tr>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm me-3">
                                                {{ strtoupper(substr($user->firstName, 0, 1)) }}{{ strtoupper(substr($user->lastName, 0, 1)) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold">{{ $user->firstName }} {{ $user->lastName }}</div>
                                                <small class="text-muted">ID: {{ $user->id }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>{{ $user->email }}</td>
                                    <td>
                                        <button
                                            data-status-id="{{ $user->id }}" data-new-status="{{ $user->status === 'active' ? 'inactive' : 'active' }}"
                                            class="status-badge border-0 text-{{ $user->status === 'active' ? 'success' : 'danger' }}">
                                            <i class="fas fa-circle me-1 small"></i>
                                            {{ ucfirst($user->status) }}
                                        </button>
                                    </td>
                                    <td>
                                        @if ($user->email_verified_at)
                                            <span class="text-success"><i class="fas fa-check-circle"></i> Verified</span>
                                        @else
                                            <span class="text-danger"><i class="fas fa-times-circle"></i> Pending</span>
                                        @endif
                                    </td>
                                    <td>{{ $user->created_at->format('d-m-Y') }}</td>
                                    <td>
                                        <div class="d-flex gap-2">
                                            <a href="{{ route('admin.user.show', $user->id) }}"
                                                class="btn btn-sm btn-info" data-bs-toggle="tooltip"
                                                title="View Details">
                                                <i class="fas fa-info"></i>
                                            </a>

                                            <form action="{{ route('admin.user.delete', $user->id) }}" method="POST">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-danger"
                                                    data-bs-toggle="tooltip" title="Delete User"
                                                    data-confirm-click="Are you sure you want to delete this user?">
                                                    <i class="fas fa-trash-alt"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    {{-- Pagination --}}
                    <div class="d-flex justify-content-between align-items-center mt-4">
                        <div class="text-muted">
                            Showing {{ $users->firstItem() }} to {{ $users->lastItem() }} of
                            {{ $users->total() }} entries
                        </div>
                        {{ $users->appends(request()->input())->links() }}
                    </div>
                </div>
            @endif
        </div>
    </div>
@endsection

@section('script')
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        $(document).ready(function() {
            let searchTimeout;

            $('#search').on('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    performSearch($(this).val());
                }, 300);
            });

            function performSearch(value) {
                if (!value.trim()) {
                    window.location.reload();
                    return;
                }
                const tbody = document.getElementById('userTableBody');
                const showMessage = (message) => {
                    const row = tbody.insertRow();
                    const cell = row.insertCell();
                    cell.colSpan = 6;
                    cell.textContent = message;
                };
                tbody.replaceChildren();
                showMessage('Loading...');
                $.ajax({
                    url: @json(url('userSearch')) + '/' + encodeURIComponent(value),
                    method: 'GET',
                    success: function(response) {
                        tbody.replaceChildren();
                        if (!response.users?.length) {
                            showMessage('No matching users found');
                            return;
                        }
                        for (const user of response.users) {
                            const id = Number(user.id);
                            if (!Number.isSafeInteger(id) || id <= 0) continue;
                            const row = tbody.insertRow();
                            row.insertCell().textContent = user.firstName + ' ' + user.lastName;
                            row.insertCell().textContent = user.email;
                            const button = document.createElement('button');
                            button.type = 'button';
                            button.className = 'status-badge border-0';
                            button.textContent = user.status;
                            button.dataset.statusId = String(id);
                            button.dataset.newStatus = user.status === 'active' ? 'inactive' : 'active';
                            row.insertCell().append(button);
                            row.insertCell().textContent = user.email_verified_at ? 'Verified' : 'Pending';
                            row.insertCell().textContent = new Date(user.created_at).toLocaleDateString('en-GB');
                            const actions = row.insertCell();
                            const link = document.createElement('a');
                            link.href = @json(url('user')) + '/' + id;
                            link.className = 'btn btn-sm btn-info';
                            link.textContent = 'View';
                            actions.append(link);
                            const form = document.createElement('form');
                            form.method = 'POST';
                            form.action = @json(url('deleteUser')) + '/' + id;
                            form.dataset.confirmSubmit = 'Are you sure you want to delete this user?';
                            for (const [name, value] of [['_token', @json(csrf_token())], ['_method', 'DELETE']]) {
                                const hidden = document.createElement('input');
                                hidden.type = 'hidden';
                                hidden.name = name;
                                hidden.value = value;
                                form.append(hidden);
                            }
                            const remove = document.createElement('button');
                            remove.type = 'submit';
                            remove.className = 'btn btn-sm btn-danger';
                            remove.textContent = 'Delete';
                            form.append(remove);
                            actions.append(form);
                        }
                    },
                    error: function() {
                        tbody.replaceChildren();
                        showMessage('Error loading results');
                    }
                });
            }
        });

        function confirmStatusChange(userId, newStatus) {
            Swal.fire({
                title: 'Confirm Status Change',
                text: `Are you sure you want to set this user to ${newStatus}?`,
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, change it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.action = @json(url('status')) + '/' + encodeURIComponent(newStatus) + '/' + encodeURIComponent(userId);
                    const token = document.createElement('input');
                    token.type = 'hidden';
                    token.name = '_token';
                    token.value = @json(csrf_token());
                    const method = document.createElement('input');
                    method.type = 'hidden';
                    method.name = '_method';
                    method.value = 'PATCH';
                    form.append(token, method);
                    document.body.appendChild(form);
                    form.submit();
                }
            });
        }
    </script>
@endsection
