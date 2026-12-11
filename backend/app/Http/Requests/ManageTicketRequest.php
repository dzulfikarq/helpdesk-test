<?php

namespace App\Http\Requests;

use App\Enums\Role;
use App\Enums\TicketStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Staff-only changes: status and assignment. A ticket may only be assigned
 * to a staff member (agent or admin).
 */
class ManageTicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('manage', $this->route('ticket'));
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'status' => ['sometimes', Rule::enum(TicketStatus::class)],
            'assigned_to' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('users', 'id')->whereIn('role', [Role::Agent->value, Role::Admin->value]),
            ],
        ];
    }
}
