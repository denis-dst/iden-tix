<?php

namespace Tests\Feature;

use App\Models\Event;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FreeEventInvitationCodeTest extends TestCase
{
    use RefreshDatabase;

    private function createEvent(bool $isFree, string $slug): Event
    {
        $tenant = Tenant::create([
            'name' => 'Tenant ' . $slug,
            'slug' => 'tenant-' . $slug,
            'email' => $slug . '@example.com',
            'phone' => '081234567890',
            'address' => 'Jakarta',
            'is_active' => true,
        ]);

        return Event::create([
            'tenant_id' => $tenant->id,
            'name' => 'Event ' . $slug,
            'slug' => $slug,
            'type' => 'seminar',
            'event_start_date' => Carbon::now()->addDays(5),
            'event_end_date' => Carbon::now()->addDays(5)->addHours(4),
            'venue' => 'Jakarta Convention Center',
            'city' => 'Jakarta',
            'status' => 'published',
            'is_free' => $isFree,
            'security_code' => '123456',
            'purchase_flow' => 'evoucher',
        ]);
    }

    public function test_free_event_shows_invitation_popup_locked_by_default(): void
    {
        $event = $this->createEvent(true, 'free-event-locked');

        $response = $this->get(route('events.show', $event->slug));

        $response->assertStatus(200);
        $response->assertSee('invitationUnlocked: false', false);
        $response->assertSee('Invitation Code');
        $response->assertDontSee('identix99');
    }

    public function test_paid_event_is_unlocked_by_default(): void
    {
        $event = $this->createEvent(false, 'paid-event-unlocked');

        $response = $this->get(route('events.show', $event->slug));

        $response->assertStatus(200);
        $response->assertSee('invitationUnlocked: true', false);
    }

    public function test_invalid_invitation_code_returns_422_and_keeps_event_locked(): void
    {
        $event = $this->createEvent(true, 'free-event-invalid-code');

        $response = $this->postJson(route('events.verify-invitation', $event->slug), [
            'invitation_code' => 'wrongcode',
        ]);

        $response->assertStatus(422)
            ->assertJson(['success' => false]);

        $showResponse = $this->get(route('events.show', $event->slug));
        $showResponse->assertSee('invitationUnlocked: false', false);
    }

    public function test_valid_invitation_code_unlocks_free_event_in_session(): void
    {
        $event = $this->createEvent(true, 'free-event-valid-code');

        $response = $this->postJson(route('events.verify-invitation', $event->slug), [
            'invitation_code' => 'identix99',
        ]);

        $response->assertStatus(200)
            ->assertJson(['success' => true]);

        $showResponse = $this->get(route('events.show', $event->slug));
        $showResponse->assertStatus(200);
        $showResponse->assertSee('invitationUnlocked: true', false);
    }
}
