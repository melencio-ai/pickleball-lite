<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\CourtBlock;
use App\Models\Venue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CompactCalendarTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;
    private const DATE = '2030-01-11';
    private const HEADERS = ['X-Calendar-Fragment' => '1'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2030, 1, 10)->setTime(0, 0));
        $this->seed();
        $this->venue = Venue::firstOrFail();
    }

    public function test_calendar_keeps_details_private_and_supports_partial_refresh(): void
    {
        $this->get(route('staff.calendar.modal', ['kind' => 'new']))->assertRedirect(route('login'));
        $this->signIn();
        $data = $this->data();
        $court = $data['court_id'];
        $this->get(route('staff.calendar', ['date' => self::DATE]))->assertOk()
            ->assertSee('calendar-dialog')->assertSee('calendar-cell calendar-free-slot')
            ->assertSee('slot-'.$court.'-19:00')->assertSee('7:00 AM');
        $this->get(route('staff.calendar.modal', ['kind' => 'new', 'date' => self::DATE, 'court' => $court, 'start' => '19:00']), self::HEADERS)
            ->assertOk()->assertSee('What would you like to add?')->assertSee('calendar-slot-selection')
            ->assertSee('7:00 PM')->assertSee('Court booking')->assertSee('Block time')->assertDontSee('Open Play');
        $this->get(route('staff.calendar.modal', ['kind' => 'book', 'date' => self::DATE, 'court' => $court, 'start' => '19:00']), self::HEADERS)
            ->assertOk()->assertSee('Add a booking')->assertSee('value="19:00"', false)->assertSee('5 hours');
        $this->postJson(route('staff.book'), $data)->assertOk()->assertJson(['message' => 'Booking confirmed.', 'date' => self::DATE]);
        $record = Booking::firstOrFail();
        $gridUrl = route('staff.calendar', ['date' => self::DATE, 'fragment' => 'grid']);
        $this->get($gridUrl)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('data-calendar-grid')->assertSee('Calendar Player')->assertSee('calendar-event--unpaid')
            ->assertSee('grid-row:26 / span 2')->assertDontSee('09170000000')
            ->assertDontSee('slot-'.$court.'-19:00')->assertDontSee('slot-'.$court.'-19:30')
            ->assertSee('slot-'.$court.'-20:00')->assertDontSee('<html', false);
        $detailUrl = route('staff.calendar.modal', ['kind' => 'booking', 'record' => $record->id, 'date' => self::DATE]);
        $this->get($detailUrl, self::HEADERS)->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertSee('Booking details')->assertSee('09170000000')->assertSee('Mark paid')->assertDontSee('<html', false);
        $this->get($detailUrl)->assertOk()->assertSee('Back to calendar');
        $this->patchJson(route('staff.paid', $record->id))->assertOk()->assertJson(['message' => 'Payment marked as received.']);
        $this->get($gridUrl)->assertOk()->assertSee('calendar-event--paid');
        $this->patchJson(route('staff.cancel', $record->id))->assertOk()->assertJson(['message' => 'Booking cancelled.']);
        $this->get($gridUrl)->assertOk()->assertSee('Cancelled and expired bookings')->assertSee('slot-'.$court.'-19:00');
    }

    public function test_block_removal_refresh_and_cross_venue_modal_access(): void
    {
        $this->signIn();
        $this->postJson(route('staff.block'), $this->data() + ['end' => '20:00', 'reason' => 'Maintenance'])->assertOk();
        $block = CourtBlock::firstOrFail();
        $url = route('staff.calendar.modal', ['kind' => 'blocked', 'record' => $block->id, 'date' => self::DATE]);
        $this->get($url, self::HEADERS)->assertOk()->assertSee('Maintenance')->assertSee('Remove block');
        $other = Venue::create(['name' => 'Other', 'address' => '', 'phone' => '', 'timezone' => 'Asia/Manila']);
        $this->actingAs($other->users()->create(['name' => 'Other', 'email' => 'other-calendar@example.test', 'password' => 'test-password-123', 'role' => 'staff']));
        $this->get($url, self::HEADERS)->assertNotFound();
        $this->signIn();
        $this->deleteJson(route('staff.unblock', $block->id))->assertOk()->assertJson(['message' => 'Court block removed.']);
        $this->assertModelMissing($block);
    }

    public function test_closed_day_and_expired_holds_do_not_hide_history(): void
    {
        $this->signIn();
        $this->venue->update([
            'qr_payments_enabled' => true,
            'payment_qr_base' => '00020101021126320014PH.PPMI.TESTQR0110TESTVENUE15204479953036085802PH5910LITE COURT6006MANILA63041052',
            'payment_messenger_url' => 'https://m.me/litecourts',
        ]);
        $this->postJson(route('staff.book'), $this->data())->assertOk();
        $record = Booking::firstOrFail();
        $gridUrl = route('staff.calendar', ['date' => self::DATE, 'fragment' => 'grid']);
        $this->get($gridUrl)->assertOk()->assertSee('data-hold-expires')->assertSee('Pending QR');
        $this->travel(21)->minutes();
        $this->get($gridUrl)->assertOk()->assertSee('Hold expired')->assertSee('slot-'.$record->court_id.'-19:00')->assertDontSee('data-hold-expires');
        $this->venue->closures()->create(['date' => self::DATE, 'reason' => 'Closed for holiday']);
        $this->get($gridUrl)->assertOk()->assertSee('Closed')->assertSee('Hold expired')->assertDontSee('slot-'.$record->court_id.'-19:00');
    }

    public function test_daily_list_retains_view_and_date_and_reuses_booking_details(): void
    {
        $this->signIn();
        $this->postJson(route('staff.book'), $this->data())->assertOk();
        $record = Booking::firstOrFail();
        $this->postJson(route('staff.block'), array_replace($this->data(), ['start' => '17:00', 'end' => '18:00', 'reason' => 'Maintenance']))->assertOk();

        $url = route('staff.calendar', ['date' => self::DATE, 'view' => 'list']);
        $this->get($url)->assertOk()->assertSee('List view')->assertSee('Calendar view')
            ->assertSee('calendar-agenda-row')->assertSeeInOrder(['Maintenance', 'Calendar Player'])
            ->assertSee('agenda-booking-'.$record->id)->assertDontSee('09170000000');
        $fragment = route('staff.calendar', ['date' => self::DATE, 'view' => 'list', 'fragment' => 'grid']);
        $this->get($fragment)->assertOk()->assertSee('calendar-agenda-row')->assertDontSee('<html', false);
        $this->patchJson(route('staff.paid', $record->id))->assertOk();
        $this->get($fragment)->assertOk()->assertSee('calendar-event--paid');
        $this->get(route('staff.calendar', ['date' => self::DATE]))->assertOk()->assertSee('calendar-agenda-row');
        $this->get(route('staff.calendar', ['date' => self::DATE, 'view' => 'calendar']))->assertOk()
            ->assertSee('compact-calendar-grid')->assertDontSee('calendar-agenda-row');
        $this->get(route('staff.calendar', ['date' => self::DATE, 'view' => 'unknown']))->assertOk()->assertSee('compact-calendar-grid');
    }

    public function test_today_hides_elapsed_grid_rows_but_preserves_active_bookings_and_full_day_list(): void
    {
        $this->signIn();
        $data = $this->data();
        $court = $data['court_id'];
        $this->postJson(route('staff.book'), array_replace($data, ['start' => '08:00', 'customer_name' => 'Earlier Player']))->assertOk();
        $this->postJson(route('staff.book'), array_replace($data, ['start' => '10:00', 'duration' => 120, 'customer_name' => 'Ongoing Player']))->assertOk();
        $this->postJson(route('staff.book'), array_replace($data, ['start' => '14:00', 'customer_name' => 'Later Player']))->assertOk();
        $this->travelTo(\Carbon\CarbonImmutable::parse(self::DATE.' 11:15:00', $this->venue->timezone));

        $url = route('staff.calendar', ['date' => self::DATE, 'view' => 'calendar']);
        $this->get($url)->assertOk()->assertViewHas('grid', function ($grid) {
            return $grid['slots'][0]['label'] === '11:00 AM'
                && (float) $grid['currentLine'] === 0.5
                && collect($grid['events'])->firstWhere('title', 'Ongoing Player')['row'] === 2;
        })->assertDontSee('Earlier Player')->assertSee('Ongoing Player')->assertSee('Later Player')
            ->assertDontSee('slot-'.$court.'-11:00')->assertSee('slot-'.$court.'-12:00');

        $this->travel(15)->minutes();
        $this->get(route('staff.calendar', ['date' => self::DATE, 'view' => 'calendar', 'fragment' => 'grid']))
            ->assertOk()->assertViewHas('grid', fn ($grid) => $grid['slots'][0]['label'] === '11:30 AM');
        $this->get(route('staff.calendar', ['date' => self::DATE, 'view' => 'list']))
            ->assertOk()->assertSeeInOrder(['Earlier Player', 'Ongoing Player', 'Later Player']);
        $this->travelTo(\Carbon\CarbonImmutable::parse(self::DATE.' 23:59:00', $this->venue->timezone));
        $this->get($url)->assertOk()->assertSee('No remaining time slots today')->assertDontSee('Later Player');
        $this->travel(1)->day();
        $this->get($url)->assertOk()->assertSee('Earlier Player')->assertSee('Later Player')
            ->assertViewHas('grid', fn ($grid) => $grid['slots'][0]['label'] === '7:00 AM');
    }

    private function signIn(): void
    {
        $this->actingAs($this->venue->users()->firstOrCreate(['email' => 'calendar@example.test'], [
            'name' => 'Staff', 'password' => 'test-password-123', 'role' => 'staff',
        ]));
    }

    private function data(): array
    {
        return ['court_id' => $this->venue->courts()->firstOrFail()->id, 'date' => self::DATE,
            'start' => '19:00', 'duration' => 60, 'customer_name' => 'Calendar Player', 'customer_phone' => '09170000000'];
    }
}
