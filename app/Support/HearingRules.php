<?php

namespace App\Support;

use App\Enums\CaseCategory;
use App\Enums\DelayCause;
use App\Enums\HearingType;
use App\Enums\Participant;
use App\Enums\PhoneUser;
use App\Enums\PostponementReason;
use App\Enums\Recording;
use App\Enums\Venue;
use App\Rules\NotInFuture;
use Illuminate\Validation\Rule;

/**
 * Validation for hearings submitted outside Filament (monitor PWA sync, API, importer).
 * Mirrors the rules of the Filament hearing form.
 */
final class HearingRules
{
    /**
     * @param  CaseCategory|null  $category  the kind of the hearing's case: only its answers are accepted
     * @return array<string, list<mixed>>
     */
    public static function rules(?CaseCategory $category = null): array
    {
        return [
            'client_uuid' => ['required', 'uuid'],
            'case_id' => ['required', 'integer', 'exists:cases,id'],
            'hearing_date' => ['required', 'date_format:Y-m-d', new NotInFuture],
            'hearing_type' => ['nullable', Rule::in(HearingType::valuesFor($category))],
            'venue' => ['nullable', Rule::enum(Venue::class)],
            'is_public' => ['nullable', 'boolean'],
            'started_late' => ['required', 'boolean'],
            'delay_minutes' => ['nullable', 'integer', 'min:16', 'max:600'],
            'delay_causes' => ['nullable', 'array'],
            'delay_causes.*' => [Rule::in(DelayCause::valuesFor($category))],
            'plea_agreement' => ['nullable', 'boolean'],
            'was_postponed' => ['required', 'boolean'],
            'postponement_reasons' => ['nullable', 'array', 'required_if_accepted:was_postponed'],
            'postponement_reasons.*' => [Rule::in(PostponementReason::valuesFor($category))],
            'recording' => ['nullable', Rule::enum(Recording::class)],
            'interpretation_needed' => ['required', 'boolean'],
            'interpretation_provided' => ['nullable', 'boolean'],
            'phone_used' => ['required', 'boolean'],
            'phone_users' => ['nullable', 'array'],
            'phone_users.*' => [Rule::in(PhoneUser::valuesFor($category))],
            'security_adequate' => ['nullable', 'boolean'],
            'security_comment' => ['nullable', 'string', 'max:2000'],
            'participants' => ['nullable', 'array'],
            'participants.*' => [Rule::in(Participant::valuesFor($category))],
            'present_party_ids' => ['nullable', 'array'],
            'present_party_ids.*' => ['integer'],
            'notes' => ['nullable', 'string', 'max:10000'],
            'next_hearing_on' => ['nullable', 'date_format:Y-m-d', 'after:hearing_date'],
            'next_hearing_time' => ['nullable', 'date_format:H:i'],
            'submit' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Hearing attributes from validated input.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    public static function attributes(array $data): array
    {
        return array_intersect_key($data, array_flip([
            'case_id', 'hearing_date', 'hearing_type', 'venue', 'is_public', 'started_late', 'delay_minutes', 'delay_causes',
            'was_postponed', 'postponement_reasons', 'plea_agreement', 'recording', 'interpretation_needed', 'interpretation_provided',
            'phone_used', 'phone_users', 'security_adequate', 'security_comment', 'participants', 'notes', 'client_uuid',
            'next_hearing_on', 'next_hearing_time',
        ]));
    }
}
