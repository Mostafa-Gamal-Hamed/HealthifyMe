<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ContactSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_contact_form_limits_message_size(): void
    {
        $this->postJson(route('contact.store'), [
            'name' => 'Demo User', 'email' => 'demo@example.test',
            'subject' => 'Demo', 'message' => str_repeat('x', 1001),
        ])->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->assertDatabaseCount('contacts', 0);
    }

    public function test_demo_contact_does_not_send_mail_without_recipient(): void
    {
        Mail::fake();
        config(['services.contact.recipient' => null]);
        $this->post(route('contact.store'), [
            'name' => 'Demo User', 'email' => 'demo@example.test',
            'subject' => 'Demo', 'message' => 'A synthetic test message.',
        ])->assertRedirect();
        $this->assertDatabaseHas('contacts', ['email' => 'demo@example.test']);
        Mail::assertNothingSent();
    }

    public function test_contact_requests_are_rate_limited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->postJson(route('contact.store'), [])->assertUnprocessable();
        }
        $this->postJson(route('contact.store'), [])->assertTooManyRequests();
    }
}
