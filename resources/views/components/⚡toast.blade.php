<?php

use Livewire\Component;

new class extends Component {
    //
};
?>
<div>
    <script>
        window.showKtToast = function(message, type = 'success') {
            if (typeof KTToast === 'undefined' || !message) return false;

            const variantMap = {
                success: 'success',
                error: 'error',
                danger: 'error',
                warning: 'warning',
                info: 'info',
                primary: 'primary',
                secondary: 'secondary',
                destructive: 'destructive',
            };

            KTToast.show({
                message,
                variant: variantMap[type] || type || 'info',
            });

            return true;
        };

        window.flushPendingSessionToast = function() {
            const stored = sessionStorage.getItem('ktPendingToast');
            if (stored) {
                try {
                    const data = JSON.parse(stored);
                    if (window.showKtToast(data.message, data.type || 'success')) {
                        sessionStorage.removeItem('ktPendingToast');
                        return;
                    }
                } catch (e) {}
            }

            const pending = window.__ktPendingSessionToast;
            if (!pending) return;
            if (window.showKtToast(pending.message, pending.type)) {
                window.__ktPendingSessionToast = null;
            }
        };

        window.bindKtToastLivewireListener = function() {
            if (window.__ktShowToastLivewireBound || typeof Livewire === 'undefined' || typeof Livewire.on !== 'function') {
                return;
            }

            window.__ktShowToastLivewireBound = true;

            Livewire.on('show-toast', (params) => {
                const data = Array.isArray(params) ? params[0] : params;
                window.showKtToast(data?.message, data?.type || 'success');
            });
        };

        if (!window.__ktToastListenersBound) {
            window.__ktToastListenersBound = true;

            document.addEventListener('DOMContentLoaded', () => {
                window.flushPendingSessionToast();
                window.bindKtToastLivewireListener();
            });
            document.addEventListener('livewire:init', window.bindKtToastLivewireListener);
            document.addEventListener('livewire:navigated', () => {
                window.flushPendingSessionToast();
                window.bindKtToastLivewireListener();
            });
        }

        window.bindKtToastLivewireListener();

        @if (session()->has('success') || session()->has('error'))
            window.__ktPendingSessionToast = {
                message: @js(session('success') ?? session('error')),
                type: @js(session()->has('success') ? 'success' : 'danger'),
            };
        @endif
    </script>
</div>
