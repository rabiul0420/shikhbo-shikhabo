@extends('layouts.app', ['title' => 'Class'])

@push('styles')
    <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
    <style>
        .subject-picker { padding: 12px; border: 1px solid #d8dee6; }
        .subject-picker-grid { display: grid; gap: 8px; max-height: 260px; overflow-y: auto; }
        .subject-picker-grid label { display: flex; align-items: center; gap: 8px; }
        .subject-picker-grid input { width: 16px; height: 16px; margin: 0; }
    </style>
@endpush

@section('content')
    <div class="admin-layout">
        @include('admin.academic.partials.sidebar', ['activeAcademic' => 'classes'])

        <div class="admin-content">
            <section class="panel">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Academic Setup</span>
                        <h2>Class</h2>
                    </div>
                    <button class="js-edit-academic" type="button" data-modal-target="add-class">Add Class</button>
                </div>
            </section>

            <section class="panel">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">List</span>
                        <h2>Class List</h2>
                        <p class="muted">Change the priority below and click Save. Lower numbers appear first.</p>
                    </div>
                </div>

                <div class="table-wrap">
                    <table id="classes-table" class="display admin-data-table">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Subjects</th>
                                <th>Priority</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($classes as $class)
                                <tr>
                                    <td>{{ $class->name }}</td>
                                    <td>
                                        @forelse ($class->subjects as $subject)
                                            <div>{{ $subject->name }}</div>
                                        @empty
                                            <span class="muted">No subjects assigned</span>
                                        @endforelse
                                    </td>
                                    @include('admin.academic.partials.priority', ['item' => $class, 'type' => 'classes'])
                                    <td>
                                        @if ($class->canBeManagedBy(auth()->user()))
<div class="table-actions">
                                            <button class="secondary-action small js-edit-academic" type="button" data-modal-target="edit-class-{{ $class->id }}">Edit</button>
                                            <form method="POST" action="{{ route('admin.classes.destroy', $class) }}" onsubmit="return confirm('Delete this class?')">
                                                @csrf
                                                @method('DELETE')
                                                <button class="danger small" type="submit">Delete</button>
                                            </form>
                                        </div>
@else
<span class="muted">Read only</span>
@endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </section>

            <div class="modal-backdrop" id="add-class" aria-hidden="true">
                <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="add-class-title">
                    <div class="modal-head">
                        <div>
                            <span class="eyebrow">Add Class</span>
                            <h3 id="add-class-title">New Class</h3>
                        </div>
                        <button class="button secondary small js-close-modal" type="button" data-modal-close="add-class">Close</button>
                    </div>

                    <form class="stack" method="POST" action="{{ route('admin.classes.store') }}">
                        @csrf
                        <label>
                            Class name
                            <input name="name" placeholder="Class 9">
                        </label>
                        <label>
                            Priority (lower numbers appear first)
                            <input type="number" name="priority" min="0" max="4294967295" step="1" value="0" required>
                        </label>
                        <div class="modal-actions">
                            <button class="button secondary js-close-modal" type="button" data-modal-close="add-class">Cancel</button>
                            <button type="submit">Add class</button>
                        </div>
                    </form>
                </div>
            </div>

            @foreach ($classes as $class)
                @continue(! $class->canBeManagedBy(auth()->user()))
                <div class="modal-backdrop" id="edit-class-{{ $class->id }}" aria-hidden="true">
                    <div class="modal-panel" role="dialog" aria-modal="true" aria-labelledby="edit-class-{{ $class->id }}-title">
                        <div class="modal-head">
                            <div>
                                <span class="eyebrow">Edit Class</span>
                                <h3 id="edit-class-{{ $class->id }}-title">{{ $class->name }}</h3>
                            </div>
                            <button class="button secondary small js-close-modal" type="button" data-modal-close="edit-class-{{ $class->id }}">Close</button>
                        </div>

                        <form class="stack" method="POST" action="{{ route('admin.classes.update', $class) }}">
                            @csrf
                            @method('PATCH')
                            <label>
                                Class name
                                <input name="name" value="{{ $class->name }}">
                            </label>
                            <label>
                                Priority (lower numbers appear first)
                                <input type="number" name="priority" min="0" max="4294967295" step="1" value="{{ $class->priority }}" required>
                            </label>
                            <input type="hidden" name="update_subjects" value="1">
                            <fieldset class="subject-picker">
                                <legend>Subjects</legend>
                                <div class="subject-picker-grid">
                                    @forelse ($subjects as $subject)
                                        <label>
                                            <input type="checkbox" name="subject_ids[]" value="{{ $subject->id }}" @checked($class->subjects->contains('id', $subject->id))>
                                            <span>{{ $subject->name }}</span>
                                        </label>
                                    @empty
                                        <span class="muted">No subjects available. Add subjects from the Subject page first.</span>
                                    @endforelse
                                </div>
                            </fieldset>
                            <div class="modal-actions">
                                <button class="button secondary js-close-modal" type="button" data-modal-close="edit-class-{{ $class->id }}">Cancel</button>
                                <button type="submit">Update class</button>
                            </div>
                        </form>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
@endsection

@include('admin.academic.partials.scripts', ['tableId' => 'classes-table', 'tableOrder' => [[2, 'asc'], [0, 'asc']]])
