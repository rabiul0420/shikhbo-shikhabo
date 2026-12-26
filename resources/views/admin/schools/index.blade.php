@extends('layouts.app', ['title' => 'Schools'])

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
@endpush

@section('content')
    <div class="admin-layout">
        @include('admin.partials.sidebar')

        <div class="admin-content">
            <section class="panel">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Schools</span>
                        <h2>School List</h2>
                    </div>
                    <div class="row">
                        <span class="count-badge">{{ $schools->count() }}</span>
                        <button class="js-edit-academic" type="button" data-modal-target="add-school">Add School</button>
                    </div>
                </div>

                @if ($schools->isEmpty())
                    <p class="muted">No schools added yet.</p>
                @else
                    <form id="activate-schools" method="POST" action="{{ route('admin.schools.activate-selected') }}" class="row" style="margin-bottom:16px">
                        @csrf
                        <span id="school-selection-count" aria-live="polite">0 selected</span>
                        <button id="activate-selected" type="submit" disabled>Activate Selected</button>
                        <button id="clear-school-selection" class="secondary-action small" type="button">Clear selection</button>
                        <span class="muted">Select all selects the current page. Selections are kept across pages.</span>
                        <div id="selected-school-inputs"></div>
                    </form>
                    <div class="table-wrap">
                        <table id="schools-table" class="display admin-data-table">
                            <thead>
                                <tr>
                                    <th data-dt-order="disable"><input type="checkbox" id="select-page-schools" aria-label="Select all schools on this page" style="width:18px;height:18px"></th>
                                    <th>Title</th>
                                    <th>Address</th>
                                    <th>Status</th>
                                    <th>Added</th>
                                    <th>Action</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($schools as $school)
                                    <tr>
                                        <td><input type="checkbox" class="school-select" value="{{ $school->id }}" aria-label="Select {{ $school->title }}" style="width:18px;height:18px"></td>
                                        <td>{{ $school->title }}</td>
                                        <td>{{ $school->address }}</td>
                                        <td>
                                            <span class="pill {{ $school->status === 'active' ? 'published' : 'draft' }}">
                                                {{ ucfirst($school->status) }}
                                            </span>
                                        </td>
                                        <td>{{ optional($school->created_at)->format('M d, Y') }}</td>
                                        <td>
                                            <div class="table-actions">
                                                <button class="secondary-action small js-edit-academic" type="button" data-modal-target="edit-school-{{ $school->id }}">Edit</button>
                                                <form method="POST" action="{{ route('admin.schools.destroy', $school) }}" onsubmit="return confirm('Delete this school?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button class="danger small" type="submit">Delete</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>

            <div class="modal-backdrop" id="add-school" aria-hidden="true">
                <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="add-school-title">
                    <div class="modal-head">
                        <div>
                            <span class="eyebrow">Add School</span>
                            <h3 id="add-school-title">New School</h3>
                        </div>
                        <button class="button secondary small js-close-modal" type="button" data-modal-close="add-school">Close</button>
                    </div>

                    <form class="stack" method="POST" action="{{ route('admin.schools.store') }}">
                        @csrf
                        <label>
                            Title
                            <input name="title" value="{{ old('title') }}" placeholder="School title">
                        </label>
                        <label>
                            Address
                            <textarea name="address" placeholder="School address">{{ old('address') }}</textarea>
                        </label>
                        <label>
                            Status
                            <select name="status">
                                <option value="pending" @selected(old('status', 'pending') === 'pending')>Pending</option>
                                <option value="active" @selected(old('status') === 'active')>Active</option>
                            </select>
                        </label>
                        <div class="modal-actions">
                            <button class="button secondary js-close-modal" type="button" data-modal-close="add-school">Cancel</button>
                            <button type="submit">Add school</button>
                        </div>
                    </form>
                </div>
            </div>

            @foreach ($schools as $school)
                <div class="modal-backdrop" id="edit-school-{{ $school->id }}" aria-hidden="true">
                    <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="edit-school-{{ $school->id }}-title">
                        <div class="modal-head">
                            <div>
                                <span class="eyebrow">Edit School</span>
                                <h3 id="edit-school-{{ $school->id }}-title">{{ $school->title }}</h3>
                            </div>
                            <button class="button secondary small js-close-modal" type="button" data-modal-close="edit-school-{{ $school->id }}">Close</button>
                        </div>

                        <form class="stack" method="POST" action="{{ route('admin.schools.update', $school) }}">
                            @csrf
                            @method('PATCH')
                            <label>
                                Title
                                <input name="title" value="{{ old('title', $school->title) }}" placeholder="School title">
                            </label>
                            <label>
                                Address
                                <textarea name="address" placeholder="School address">{{ old('address', $school->address) }}</textarea>
                            </label>
                            <label>
                                Status
                                <select name="status">
                                    <option value="pending" @selected(old('status', $school->status) === 'pending')>Pending</option>
                                    <option value="active" @selected(old('status', $school->status) === 'active')>Active</option>
                                </select>
                            </label>
                            <div class="modal-actions">
                                <button class="button secondary js-close-modal" type="button" data-modal-close="edit-school-{{ $school->id }}">Cancel</button>
                                <button type="submit">Update school</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@include('admin.academic.partials.scripts', ['tableId' => 'schools-table', 'tableOrder' => [[1, 'asc']]])

@push('scripts')
<script>
    $(function () {
        const form = document.getElementById('activate-schools');
        if (!form) return;
        const selected = new Set();
        const table = document.getElementById('schools-table');
        const selectPage = document.getElementById('select-page-schools');
        const sync = () => {
            const boxes = Array.from(table.querySelectorAll('tbody .school-select'));
            boxes.forEach(box => { box.checked = selected.has(box.value); });
            const checked = boxes.filter(box => box.checked).length;
            selectPage.checked = boxes.length > 0 && checked === boxes.length;
            selectPage.indeterminate = checked > 0 && checked < boxes.length;
            selectPage.disabled = boxes.length === 0;
            document.getElementById('school-selection-count').textContent = selected.size + ' selected';
            document.getElementById('activate-selected').disabled = selected.size === 0;
        };
        table.addEventListener('change', event => {
            if (event.target.matches('.school-select')) {
                if (event.target.checked) selected.add(event.target.value);
                else selected.delete(event.target.value);
                sync();
            }
        });
        selectPage.addEventListener('change', () => {
            table.querySelectorAll('tbody .school-select').forEach(box => {
                if (selectPage.checked) selected.add(box.value);
                else selected.delete(box.value);
            });
            sync();
        });
        document.getElementById('clear-school-selection').addEventListener('click', () => {
            selected.clear();
            sync();
        });
        $('#schools-table').on('draw.dt', sync);
        form.addEventListener('submit', event => {
            if (!selected.size) { event.preventDefault(); return; }
            const inputs = document.getElementById('selected-school-inputs');
            inputs.replaceChildren();
            selected.forEach(id => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'school_ids[]';
                input.value = id;
                inputs.appendChild(input);
            });
            document.getElementById('activate-selected').disabled = true;
        });
        sync();
    });
</script>
@endpush