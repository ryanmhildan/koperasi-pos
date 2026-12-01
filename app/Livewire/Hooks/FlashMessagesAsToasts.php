<?php

namespace App\Livewire\Hooks;

use Livewire\ComponentHook;

/**
 * Turns messages flashed during a Livewire action into a toast.
 *
 * Livewire clears flash data at the end of every update that does not redirect, so a
 * message flashed by one component (for example a modal) was never shown if that
 * component's own view had no banner for it. Converting it here shows every message
 * the same way, wherever it was flashed. Redirects keep their flash for the next page.
 */
class FlashMessagesAsToasts extends ComponentHook
{
    /** Session key => toast type */
    private const KEYS = ['success' => 'success', 'message' => 'success', 'error' => 'error'];

    public function call($method, $params, $returnEarly)
    {
        return function () {
            if ($this->storeGet('redirect')) {
                return;
            }

            $new = session()->get('_flash.new', []);            foreach (self::KEYS as $key => $type) {
                if (in_array($key, $new, true) && filled(session($key))) {
                    $this->component->dispatch('toast', type: $type, message: (string) session($key));
                    // Shown as a toast; do not also render it in an inline banner.
                    session()->forget($key);
                }
            }
        };
    }
}
