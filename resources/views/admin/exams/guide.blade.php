@extends('layouts.app', ['title' => 'Study guide'])

@section('content')
<div class="admin-layout">
    @include('admin.partials.sidebar')
    <div class="admin-content">
        <form class="panel stack" method="POST" action="{{ route('admin.exams.guide.save', $exam) }}">
            @csrf
            @method('PUT')
            <a href="{{ route('admin.exams.index') }}">← Exams</a>
            <h1>{{ $exam->title }}</h1>
            <p>{{ $exam->chapter_names }}</p>
            <p>Write a Bengali guide for this exam. Use original practice questions separate from the exam bank. Include at least one complete sample and one FAQ to publish.</p>
            @foreach ($errors->all() as $error)
                <p role="alert">{{ $error }}</p>
            @endforeach
            @foreach (['intro' => 'Chapter overview', 'topics' => 'Topics (one per line)', 'tips' => 'Preparation tips'] as $key => $label)
                <label>{{ $label }}
                    <textarea name="{{ $key }}" rows="5">{{ old($key, $guide[$key] ?? '') }}</textarea>
                </label>
            @endforeach
            @foreach (['samples' => ['question', 'options', 'answer', 'explanation'], 'faq' => ['question', 'answer']] as $group => $fields)
                @for ($i = 0; $i < 5; $i++)
                    <details class="panel-soft" @if (!$i || $errors->has("$group.$i.*")) open @endif>
                        <summary>{{ $group === 'samples' ? 'Sample MCQ' : 'FAQ' }} {{ $i + 1 }} · {{ old("$group.$i.question", $guide[$group][$i]['question'] ?? '') }}</summary>
                        @foreach ($fields as $field)
                            <label>{{ $field === 'options' ? 'Options (one per line)' : ucfirst($field) }}
                                <textarea rows="{{ $field === 'options' ? 4 : 2 }}" name="{{ $group }}[{{ $i }}][{{ $field }}]">{{ old("$group.$i.$field", $guide[$group][$i][$field] ?? '') }}</textarea>
                            </label>
                        @endforeach
                    </details>
                @endfor
            @endforeach
            <input type="hidden" name="published" value="0">
            <label><input type="checkbox" name="published" value="1" @checked(old('published', $guide['published'] ?? false))> Publish guide and allow indexing when the exam has questions</label>
            <button>Save guide</button>
        </form>
    </div>
</div>
@endsection
