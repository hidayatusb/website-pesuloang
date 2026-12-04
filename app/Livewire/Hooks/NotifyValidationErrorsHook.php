<?php

namespace App\Livewire\Hooks;

use Illuminate\Support\Js;
use Illuminate\Validation\ValidationException;
use Livewire\ComponentHook;

class NotifyValidationErrorsHook extends ComponentHook
{
    public function exception($e, $stopPropagation): void
    {
        if (! $e instanceof ValidationException) {
            return;
        }

        $messages = $e->validator->errors()->all();
        $count = count($messages);

        if ($count === 0) {
            return;
        }

        $message = $count === 1
            ? $messages[0]
            : "Ada {$count} field yang perlu dilengkapi sebelum disimpan.";

        // Same-request toast (reliable even if browser event listeners lag).
        $this->component->js('window.showKtToast('.Js::from($message).', "error")');

        // Keep event dispatch for other listeners.
        $this->component->dispatch('show-toast', message: $message, type: 'error');
    }
}
