@extends('layouts.app', ['title' => 'Register'])

@push('styles')
    <style>
        .auth-page {
            min-height: calc(100vh - 270px);
            display: grid;
            place-items: center;
            padding: 28px 0;
        }

        .auth-card {
            width: min(100%, 560px);
            padding: 28px;
            border-radius: 8px;
            border-color: #d8dee7;
            box-shadow: 0 14px 38px rgba(31, 45, 61, .10);
        }

        .auth-card .page-head {
            display: block;
            margin-bottom: 22px;
            text-align: center;
        }

        .auth-card h1 {
            font-size: 30px;
            margin-bottom: 8px;
        }

        .auth-card .muted {
            margin-bottom: 0;
        }

        .auth-form {
            gap: 16px;
        }

        .auth-form label {
            color: #2f3d4c;
        }

        .auth-form input,
        .auth-form select {
            min-height: 44px;
            border-radius: 6px;
            background: #fbfcfd;
        }

        .auth-form span.muted {
            font-size: 13px;
            line-height: 1.45;
        }

        .auth-form button {
            width: 100%;
            min-height: 44px;
            border-radius: 6px;
            margin-top: 2px;
        }

        .auth-login-link {
            margin: 18px 0 0;
            text-align: center;
            font-size: 14px;
        }

        .auth-login-link a {
            color: var(--primary);
        }

        .school-options {
            max-height: 220px;
            overflow-y: auto;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background: #fff;
            box-shadow: 0 6px 18px rgba(31, 45, 61, .12);
        }
        .school-options[hidden] { display: none; }
        .school-options [role="option"] {
            padding: 10px 12px;
            cursor: pointer;
            font-weight: 400;
            color: #2f3d4c;
        }
        .school-options [aria-selected="true"],
        .school-options [role="option"]:hover {
            background: #e8f0ff;
            color: #1d4ed8;
        }
        #school-search:focus { border-color: #2563eb; outline: 2px solid #dbeafe; }

        @media (max-width: 620px) {
            .auth-page {
                min-height: auto;
                padding: 14px 0;
            }

            .auth-card {
                padding: 22px 18px;
            }
        }
    </style>
@endpush

@section('content')
    <div class="auth-page">
        <section class="panel auth-card">
            <div class="page-head">
                <div>
                    <h1>Create Account</h1>
                    <p class="muted">Register as a student user.</p>
                </div>
            </div>

            <form class="stack auth-form" method="POST" action="{{ route('register') }}" enctype="multipart/form-data">
                @csrf
                <label>
                    Name
                    <input name="name" value="{{ old('name') }}" autofocus>
                </label>
                <label>
                    Mobile Number
                    <input type="tel" name="phone" value="{{ old('phone') }}" placeholder="01XXXXXXXXX" required>
                </label>
                <label>
                    Class
                    <select name="academic_class_id">
                        <option value="">Select class</option>
                        @foreach ($classes as $class)
                            <option value="{{ $class->id }}" @selected((string) old('academic_class_id') === (string) $class->id)>{{ $class->name }}</option>
                        @endforeach
                    </select>
                </label>
                <label>
                    School
                    <input
                        id="school-search"
                        name="school_name"
                        value="{{ old('school_name') }}"
                        role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="school-options" aria-describedby="school-help"
                        placeholder="Search or type your school name"
                        autocomplete="off"
                    >
                    <div id="school-options" class="school-options" role="listbox" aria-label="Schools" hidden>
                        @foreach ($schools as $school)
                            <div role="option">{{ $school->title }}</div>
                        @endforeach
                    </div>
                    <span id="school-help" class="muted">Search your school. If it is not listed, type the name and it will be added as pending.</span>
                </label>
                <label>
                    Profile Picture
                    <input type="file" name="profile_photo" accept="image/png,image/jpeg,image/webp">
                    <span class="muted">Optional. JPG, PNG, or WebP image up to 2 MB.</span>
                </label>
                <label>
                    Password
                    <input type="password" name="password">
                </label>
                <label>
                    Confirm Password
                    <input type="password" name="password_confirmation">
                </label>
                <label>
                    {{ __('referrals.optional_code') }}
                    <input name="referral_code" value="{{ old('referral_code', $referralCode) }}" maxlength="36" autocomplete="off">
                </label>
                @error('referral_code')
                    <span role="alert">{{ $message }}</span>
                @enderror
                <button type="submit">Create account</button>
            </form>
            <p class="muted auth-login-link">Already registered? <a href="{{ route('login') }}"><strong>Login</strong></a>.</p>
        </section>
    </div>
@endsection

@push('scripts')
    <script>
        const schoolInput = document.getElementById('school-search');
        const schoolHelp = document.getElementById('school-help');
        const schoolNames = @json($schools->pluck('title')->values());

        if (schoolInput && schoolHelp) {
            const syncSchoolHelp = () => {
                const value = schoolInput.value.trim().toLowerCase();
                const exists = schoolNames.some((name) => name.toLowerCase() === value);

                if (! value) {
                    schoolHelp.textContent = 'Search your school. If it is not listed, type the name and it will be added as pending.';
                    return;
                }

                schoolHelp.textContent = exists
                    ? 'Existing school selected.'
                    : 'New school name: it will be added as pending after registration.';
            };

            const list = document.getElementById('school-options');
            let active = -1;
            let choices = [];
            const close = () => {
                list.hidden = true;
                schoolInput.setAttribute('aria-expanded', 'false');
                schoolInput.removeAttribute('aria-activedescendant');
                active = -1;
            };
            const select = (index) => {
                schoolInput.value = choices[index];
                syncSchoolHelp();
                close();
            };
            const highlight = () => {
                Array.from(list.children).forEach((option, index) => {
                    option.setAttribute('aria-selected', String(index === active));
                    if (index === active) {
                        schoolInput.setAttribute('aria-activedescendant', option.id);
                        option.scrollIntoView({ block: 'nearest' });
                    }
                });
            };
            const open = () => {
                const query = schoolInput.value.trim();
                choices = schoolNames.filter(name => name.toLowerCase().includes(query.toLowerCase()));
                const isNew = query && !schoolNames.some(name => name.toLowerCase() === query.toLowerCase());
                if (isNew) choices.push(query);
                list.replaceChildren();
                active = -1;
                schoolInput.removeAttribute('aria-activedescendant');
                choices.forEach((name, index) => {
                    const option = document.createElement('div');
                    option.id = 'school-option-' + index;
                    option.setAttribute('role', 'option');
                    option.setAttribute('aria-selected', 'false');
                    option.textContent = isNew && index === choices.length - 1 ? '+ Add new school: ' + name : name;
                    option.addEventListener('mousedown', event => event.preventDefault());
                    option.addEventListener('click', () => select(index));
                    list.appendChild(option);
                });
                if (!choices.length) {
                    const empty = document.createElement('div');
                    empty.textContent = 'Type to search or add your school.';
                    list.appendChild(empty);
                }
                list.hidden = false;
                schoolInput.setAttribute('aria-expanded', 'true');
            };
            schoolInput.addEventListener('focus', open);
            schoolInput.addEventListener('click', open);
            schoolInput.addEventListener('blur', close);
            schoolInput.addEventListener('keydown', event => {
                if (event.key === 'Escape') { close(); return; }
                if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
                    event.preventDefault();
                    if (list.hidden) open();
                    if (!choices.length) return;
                    active = (active + (event.key === 'ArrowDown' ? 1 : -1) + choices.length) % choices.length;
                    highlight();
                } else if (event.key === 'Enter' && !list.hidden) {
                    event.preventDefault();
                    if (active >= 0) select(active);
                    else close();
                }
            });
            schoolInput.addEventListener('input', () => { syncSchoolHelp(); open(); });
            syncSchoolHelp();
        }
    </script>
@endpush
