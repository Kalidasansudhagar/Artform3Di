{{--
    Floating-label field bound to an Alpine `form` / `errors` scope (see authForm in alpine.js).
    Password fields get a show/hide toggle driven by `showPassword`.
--}}
@props(['name', 'label', 'type' => 'text', 'autocomplete' => null, 'hint' => null, 'idPrefix' => '', 'options' => null])

@php
    $id = $idPrefix.$name;
    $password = $type === 'password';
@endphp

<div {{ $attributes }}>
    <div class="relative">
        <label class="field" for="{{ $id }}">
            @if ($options !== null)
                {{-- Select (e.g. state): the label always sits raised. --}}
                <select id="{{ $id }}" name="{{ $name }}" x-model="form.{{ $name }}" @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                        class="field-input peer cursor-pointer appearance-none bg-[length:12px] bg-[right_2px_center] bg-no-repeat pr-6"
                        style="background-image: url(&quot;data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 12 12'%3E%3Cpath d='M2 4l4 4 4-4' fill='none' stroke='%238a867e' stroke-width='1.5'/%3E%3C/svg%3E&quot;)"
                        :aria-invalid="!!errors.{{ $name }}" aria-describedby="{{ $id }}-error">
                    <option value="">Select…</option>
                    @foreach ($options as $option)
                        <option value="{{ $option }}">{{ $option }}</option>
                    @endforeach
                </select>
                <span class="field-label !top-0 !text-[11px] !tracking-[0.2em] !uppercase">{{ $label }}</span>
            @else
            <input id="{{ $id }}" name="{{ $name }}" type="{{ $type }}" @if ($password) :type="showPassword ? 'text' : 'password'" @endif
                   x-model="form.{{ $name }}" placeholder=" " @if ($autocomplete) autocomplete="{{ $autocomplete }}" @endif
                   @class(['field-input peer', 'pr-12' => $password])
                   :aria-invalid="!!errors.{{ $name }}" aria-describedby="{{ $id }}-error">
            <span class="field-label">{{ $label }}</span>
            @endif
        </label>

        @if ($password)
            <button type="button" @click="showPassword = !showPassword"
                    class="absolute right-0 bottom-1.5 flex h-9 w-9 items-center justify-center text-smoke transition hover:text-ink"
                    :aria-label="showPassword ? 'Hide password' : 'Show password'">
                <x-icon name="eye" x-show="!showPassword" />
                <x-icon name="eye-off" x-show="showPassword" x-cloak />
            </button>
        @endif
    </div>

    <p id="{{ $id }}-error" class="field-error" x-show="errors.{{ $name }}" x-text="errors.{{ $name }}" x-cloak></p>
    @if ($hint)
        <p class="mt-2 text-xs text-smoke" x-show="!errors.{{ $name }}">{{ $hint }}</p>
    @endif
</div>
