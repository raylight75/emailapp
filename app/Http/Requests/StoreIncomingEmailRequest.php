<?php

namespace App\Http\Requests;

use App\Data\IncomingEmailData;
use Illuminate\Foundation\Http\FormRequest;

class StoreIncomingEmailRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'from' => ['required', 'email'],
            'subject' => ['required', 'string', 'max:500'],
            'body' => ['required', 'string', 'min:30'],
            'external_message_id' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function toData(): IncomingEmailData
    {
        return new IncomingEmailData(
            from: $this->string('from')->toString(),
            subject: $this->string('subject')->toString(),
            body: $this->string('body')->toString(),
            externalMessageId: $this->input('external_message_id'),
        );
    }
}
