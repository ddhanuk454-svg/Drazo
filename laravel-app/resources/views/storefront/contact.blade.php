@extends('storefront.layout')
@section('title', 'Contact us | ' . ($siteSettings['site_name'] ?? 'DRAZOE'))
@section('content')
<section class="info-page market-shell">
    <div class="info-heading">
        <span class="section-kicker">WE ARE HERE TO HELP</span>
        <h1>Contact us</h1>
        <p>Send our support team a message and we will get back to you.</p>
    </div>
    @if(session('contact_success'))<div class="account-message account-message-success" role="status">{{ session('contact_success') }}</div>@endif
    @if($errors->any())<div class="account-message account-message-error" role="alert">{{ $errors->first() }}</div>@endif
    <div class="contact-layout">
        <aside class="contact-details">
            <h2>Get in touch</h2>
            @if(!empty($siteSettings['contact_email']))<p><i class="fa-regular fa-envelope" aria-hidden="true"></i> <a href="mailto:{{ $siteSettings['contact_email'] }}">{{ $siteSettings['contact_email'] }}</a></p>@endif
            @if(!empty($siteSettings['contact_phone']))<p><i class="fa-solid fa-phone" aria-hidden="true"></i> <a href="tel:{{ $siteSettings['contact_phone'] }}">{{ $siteSettings['contact_phone'] }}</a></p>@endif
            <p>Messages submitted here are recorded as support tickets for our team.</p>
        </aside>
        <form class="contact-form" method="post" action="{{ route('contact.submit') }}">
            @csrf
            <div class="contact-form-grid">
                <div class="contact-field"><label for="contact-name">Your name</label><input id="contact-name" name="sender_name" maxlength="120" required value="{{ old('sender_name', session('user_name')) }}"></div>
                <div class="contact-field"><label for="contact-email">Email address</label><input id="contact-email" name="sender_email" type="email" maxlength="190" required value="{{ old('sender_email') }}"></div>
                <div class="contact-field contact-field-full"><label for="contact-subject">Subject</label><input id="contact-subject" name="subject" maxlength="180" required value="{{ old('subject') }}"></div>
                <div class="contact-field contact-field-full"><label for="contact-message">Message</label><textarea id="contact-message" name="message" rows="6" maxlength="10000" required>{{ old('message') }}</textarea></div>
            </div>
            <button class="account-primary-button" type="submit">Send message <i class="fa-solid fa-arrow-right" aria-hidden="true"></i></button>
        </form>
    </div>
</section>
@endsection
