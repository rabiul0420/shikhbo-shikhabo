<td data-order="{{ $item->priority }}">
    @if ($item->canBeManagedBy(auth()->user()))
        <form class="inline-priority" method="POST" action="{{ route('admin.academic.priority.update', ['type' => $type, 'id' => $item->id]) }}">
            @csrf
            @method('PATCH')
            <div class="inline-priority-controls">
                <input type="number" name="priority" min="0" max="4294967295" step="1" value="{{ $item->priority }}" aria-label="Sort order for {{ $item->name }}" required>
                <button type="submit" class="small secondary-action">Save</button>
            </div>
            <span class="inline-priority-status muted" role="status" aria-live="polite"></span>
        </form>
    @else
        {{ $item->priority }}
    @endif
</td>

@once
    @push('styles')
        <style>
            .inline-priority { min-width: 156px; }
            .inline-priority-controls { display: flex; align-items: center; gap: 6px; }
            .inline-priority input { width: 90px; min-height: 34px; padding: 6px 8px; }
            .inline-priority-status { display: block; max-width: 240px; font-size: 12px; white-space: normal; }
        </style>
    @endpush
    @push('scripts')
        <script src="{{ asset('js/academic-priority.js') }}" defer></script>
    @endpush
@endonce
