{{-- Flash messages are serialized as data, never interpreted as HTML. --}}
@if (session()->has('success') || session()->has('error') || $errors->any())
    <script nonce="{{ request()->attributes->get('csp_nonce') }}">
        (() => {
            const success = {{ Illuminate\Support\Js::from(session('success')) }};
            const error = {{ Illuminate\Support\Js::from(session('error')) }};
            const messages = {{ Illuminate\Support\Js::from($errors->all()) }};
            if (messages.length || error) {
                Swal.fire({ icon: 'error', title: 'Oops...', text: messages.length ? messages.join('\n') : String(error) });
            } else if (success) {
                Swal.fire({ icon: 'success', title: 'Success!', text: String(success) });
            }
        })();
    </script>
@endif
