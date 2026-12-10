@php
    $branchFields = is_array($branchFormToPrompt->fields ?? [])
        ? $branchFormToPrompt->fields
        : (is_string($branchFormToPrompt->fields ?? '') ? json_decode($branchFormToPrompt->fields, true) : []);
    $branchFields = is_array($branchFields) ? $branchFields : [];
@endphp

<div class="cp-sheet-overlay cp-branch-overlay" aria-hidden="false">
    <div class="cp-sheet-backdrop"></div>
    <section class="cp-sheet cp-branch-panel" role="dialog" aria-modal="true" aria-labelledby="branch-form-title">
        <div class="cp-sheet-handle" aria-hidden="true"></div>
        <div class="cp-sheet-heading">
            <div>
                <h2 id="branch-form-title">{{ __('Complete additional details') }}</h2>
                <p>{{ __('Please provide a few details to help us set up your branch preferences.') }}</p>
            </div>
        </div>

        <form action="{{ route('user.branch-form.submit') }}" method="post" enctype="multipart/form-data" class="cp-branch-form">
            @csrf
            @foreach($branchFields as $index => $field)
                @php
                    $fieldType = $field['type'] ?? '';
                    $fieldName = $field['name'] ?? '';
                    $fieldId = 'branch-field-'.\Illuminate\Support\Str::slug($fieldName).'-'.$index;
                    $isRequired = ($field['validation'] ?? '') === 'required';
                @endphp
                <div class="cp-branch-field">
                    <label for="{{ $fieldId }}">{{ $fieldName }}@if($isRequired)<span aria-hidden="true"> *</span>@endif</label>

                    @if($fieldType === 'text')
                        <input id="{{ $fieldId }}" type="text" name="branch_form[{{ $fieldName }}]" @if($isRequired) required @endif>
                    @elseif($fieldType === 'date')
                        <input id="{{ $fieldId }}" type="date" name="branch_form[{{ $fieldName }}]" @if($isRequired) required @endif>
                    @elseif($fieldType === 'checkbox')
                        <div class="cp-branch-options">
                            @foreach(($field['options'] ?? []) as $optionIndex => $option)
                                <label class="cp-branch-choice" for="{{ $fieldId }}-{{ $optionIndex }}">
                                    <input id="{{ $fieldId }}-{{ $optionIndex }}" type="checkbox" name="branch_form[{{ $fieldName }}][]" value="{{ $option }}" @if($isRequired && $optionIndex === 0) required @endif>
                                    <span>{{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif($fieldType === 'radio')
                        <div class="cp-branch-options">
                            @foreach(($field['options'] ?? []) as $optionIndex => $option)
                                <label class="cp-branch-choice" for="{{ $fieldId }}-{{ $optionIndex }}">
                                    <input id="{{ $fieldId }}-{{ $optionIndex }}" type="radio" name="branch_form[{{ $fieldName }}]" value="{{ $option }}" @if($isRequired) required @endif>
                                    <span>{{ $option }}</span>
                                </label>
                            @endforeach
                        </div>
                    @elseif($fieldType === 'dropdown')
                        <select id="{{ $fieldId }}" name="branch_form[{{ $fieldName }}]" @if($isRequired) required @endif>
                            <option value="">{{ __('Select an option') }}</option>
                            @foreach(($field['options'] ?? []) as $option)
                                <option value="{{ $option }}">{{ $option }}</option>
                            @endforeach
                        </select>
                    @elseif($fieldType === 'file')
                        <input id="{{ $fieldId }}" type="file" name="branch_form[{{ $fieldName }}]" accept="image/*,.pdf,.doc,.docx,.txt" @if($isRequired) required @endif>
                        <small>{{ __('Allowed file types: images, PDF, DOC, DOCX and TXT. Maximum size: 5 MB.') }}</small>
                    @endif
                </div>
            @endforeach

            <button class="cp-branch-submit" type="submit">{{ __('Submit details') }}</button>
        </form>
    </section>
</div>
