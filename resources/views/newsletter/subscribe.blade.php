<x-guest-layout>
    <h1 class="h4 mb-3">{{ __('Subscribe to the newsletter') }}</h1>

    <form method="post" action="{{ route('newsletter.store') }}">
        @csrf
        <label class="form-label" for="newsletter-email">{{ __('Email address') }}</label>
        <input type="email" name="email" id="newsletter-email" class="form-control is-invalid"
            value="{{ old('email') }}" autocomplete="email" maxlength="255" required autofocus
            aria-invalid="true" aria-describedby="newsletter-email-error">
        <div id="newsletter-email-error" class="invalid-feedback" role="alert">
            {{ $errors->first('email') }}
        </div>
        <div class="mt-3 d-flex align-items-center gap-3">
            <button type="submit" class="btn btn-primary">{{ __('Subscribe') }}</button>
            <a href="{{ route('/') }}">{{ __('Back to home') }}</a>
        </div>
    </form>
</x-guest-layout>
