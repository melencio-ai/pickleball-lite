<?php

namespace Tests\Feature;

use App\Models\Booking;
use App\Models\User;
use App\Models\Venue;
use App\Services\VenueNotifications;
use App\Services\VenueInvitations;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class NotificationTargetsTest extends TestCase
{
    use RefreshDatabase;

    private Venue $venue;
    private User $owner;
    private User $staff;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(now()->setDate(2030,1,10)->setTime(0,0));
        $this->seed();
        $this->venue = Venue::firstOrFail();
        $this->owner = $this->venue->users()->create(['name'=>'Owner','email'=>'target-owner@example.test','password'=>'test-password-123','role'=>'owner']);
        $this->staff = $this->venue->users()->create(['name'=>'Staff','email'=>'target-staff@example.test','password'=>'test-password-123','role'=>'staff']);
        $this->actingAs($this->owner);
    }

    private function notice(string $category, string $key, string $destination='calendar', bool $ownerOnly=false): object
    {
        VenueNotifications::emit($this->venue,$category,$key,'Test notification','Test message',$destination,$ownerOnly);
        return DB::table('venue_notifications')->where('user_id',$this->owner->id)->where('event_key',$this->venue->id.':'.$category.':'.$key)->first();
    }

    private function viewUrl(object $n): string
    {
        return route('app.notifications.view',['record'=>$n->id]);
    }

    private function open(object $n): string
    {
        $response=$this->post($this->viewUrl($n))->assertStatus(303);
        $this->assertNotNull(DB::table('venue_notifications')->where('id',$n->id)->value('read_at'));
        return $response->headers->get('Location');
    }

    private function booking(Venue $venue): Booking
    {
        return $venue->courts()->firstOrFail()->bookings()->create([
            'reference'=>(string)Str::ulid(),'starts_at'=>'2030-01-12 10:00:00','ends_at'=>'2030-01-12 11:00:00',
            'customer_name'=>'Exact court customer','customer_phone'=>'09171234567','total'=>40000,'source'=>'online',
            'payment_token'=>Str::random(48),'payment_qr_payload'=>'TEST','payment_messenger_url'=>'https://m.me/test',
            'payment_expires_at'=>now()->addMinutes(20),
        ]);
    }

    public function test_view_opens_exact_booking_with_payment_controls_and_marks_only_own_notification_read(): void
    {
        $booking=$this->booking($this->venue);
        $n=$this->notice('payment','booking-pending-'.$booking->id);
        $another=$this->notice('booking','created-'.$booking->id);
        $this->get(route('app.notifications.drawer'))->assertOk()->assertSee('Review payment')->assertSee($this->viewUrl($n));
        $this->get(route('app.notifications.index'))->assertOk()->assertSee('View booking');
        $this->getJson(route('app.notifications.count'))->assertJson(['unread'=>2]);
        $this->get($this->viewUrl($n))->assertStatus(405);
        $this->actingAs($this->staff)->post($this->viewUrl($n))->assertNotFound();
        $this->assertNull(DB::table('venue_notifications')->where('id',$n->id)->value('read_at'));
        $this->actingAs($this->owner);
        $url=$this->open($n);
        $this->getJson(route('app.notifications.count'))->assertJson(['unread'=>1]);
        $this->assertNull(DB::table('venue_notifications')->where('id',$another->id)->value('read_at'));
        $this->assertNull(DB::table('venue_notifications')->where('user_id',$this->staff->id)->where('event_key',$n->event_key)->value('read_at'));
        $this->assertStringContainsString('date=2030-01-12',$url);
        $this->assertStringContainsString('action=booking',$url);
        $this->assertStringContainsString('record='.$booking->id,$url);
        $page=$this->get($url)->assertOk()->assertViewHas('date','2030-01-12');
        $modal=$page->viewData('initialModal');
        $details=$this->get($modal,['X-Calendar-Fragment'=>'1'])->assertOk()->assertSee('Exact court customer')->assertSee('Verify Messenger payment');
        $this->assertMatchesRegularExpression('/<details class="calendar-verify"[^>]*\bopen\b[^>]*>/',$details->getContent());
        $readAt=DB::table('venue_notifications')->where('id',$n->id)->value('read_at');
        $this->travel(1)->minutes();
        $this->open($n);
        $this->assertSame($readAt,DB::table('venue_notifications')->where('id',$n->id)->value('read_at'));
        $booking->forceFill(['cancelled_at'=>now()])->save();
        $this->get($modal,['X-Calendar-Fragment'=>'1'])->assertOk()->assertSee('Cancelled')->assertDontSee('Confirm payment');
        $this->owner->venues()->detach($this->venue->id);
        $this->post($this->viewUrl($another))->assertNotFound();
    }

    public function test_open_play_target_is_exact_player_even_after_session_cancellation(): void
    {
        $session=$this->venue->openPlaySessions()->create([
            'name'=>'Exact session','starts_at'=>'2030-01-11 10:00:00','ends_at'=>'2030-01-11 11:00:00',
            'capacity'=>24,'price'=>20000,'skill_level'=>'all',
        ]);
        $session->courts()->attach($this->venue->courts()->firstOrFail()->id);
        $player=$session->registrations()->create([
            'reference'=>(string)Str::ulid(),'customer_name'=>'Exact player','customer_phone'=>'09171234567',
            'total'=>20000,'source'=>'online','payment_token'=>Str::random(48),'payment_qr_payload'=>'TEST',
            'payment_messenger_url'=>'https://m.me/test','payment_expires_at'=>now()->addMinutes(20),
        ]);
        $n=$this->notice('payment','open-play-pending-'.$player->id,'open-play');
        $url=$this->open($n);
        $this->assertStringEndsWith('#registration-'.$player->id,$url);
        $page=$this->get($url)->assertOk()->assertSee('Exact session')->assertSee('Exact player')->assertSee('notification-target');
        $this->assertMatchesRegularExpression('/<details\s+open\s*><summary>Verify Messenger payment/',$page->getContent());
        $session->forceFill(['cancelled_at'=>now()])->save();
        $player->forceFill(['cancelled_at'=>now()])->save();
        $this->get($url)->assertOk()->assertSee('Exact player')->assertDontSee('Confirm payment');
        $n=$this->notice('open_play','session-cancelled-'.$session->id,'open-play');
        $this->get($this->open($n))->assertOk()->assertSee('Exact session')->assertSee('Cancelled');
    }

    public function test_cross_venue_or_missing_target_falls_back_without_disclosing_other_records(): void
    {
        $other=Venue::create(['name'=>'Other venue','address'=>'','phone'=>'','timezone'=>'Asia/Manila']);
        $other->courts()->create(['name'=>'Other court','hourly_rate'=>40000]);
        $booking=$this->booking($other);
        $n=$this->notice('booking','created-'.$booking->id);
        $url=$this->open($n);
        $this->assertStringEndsWith('/venues/'.$this->venue->slug.'/calendar',$url);
        $this->get($url)->assertOk()->assertSee('The original item is no longer available')->assertDontSee('Exact court customer');
        $this->get(route('app.staff.calendar',['venueSlug'=>$this->venue->slug,'action'=>'booking','record'=>$booking->id]))->assertNotFound();
    }

    public function test_owner_targets_link_to_exact_member_reward_and_subscription_payment(): void
    {
        $inviteUrl=VenueInvitations::issue($this->venue,'new-target@example.test','staff',$this->owner);
        $member=VenueInvitations::accept(basename($inviteUrl),null,['name'=>'New teammate','password'=>'test-password-123']);
        $n=DB::table('venue_notifications')->where('user_id',$this->owner->id)->where('category','account')->first();
        $url=$this->open($n);
        $this->assertStringEndsWith('#member-'.$member->id,$url);
        $this->get($url)->assertOk()->assertSee('New teammate');

        DB::table('venue_subscriptions')->where('venue_id',$this->venue->id)->update(['status'=>'active','renewal_date'=>now()->addYear()->toDateString()]);
        $sub=DB::table('venue_subscriptions')->where('venue_id',$this->venue->id)->first();
        $grant=DB::table('venue_reward_grants')->insertGetId(['venue_id'=>$this->venue->id,'milestone'=>'streak_100','months'=>1,'monthly_value'=>100000,'earned_at'=>now()]);
        $n=$this->notice('subscription','rewards-earned-streak_100','rewards',true);
        $url=$this->open($n);
        $this->assertStringEndsWith('#reward-'.$grant,$url);
        $this->get($url)->assertOk()->assertSee('100-day streak');
        $payment=DB::table('subscription_payment_requests')->insertGetId([
            'venue_subscription_id'=>$sub->id,'requested_by'=>$this->owner->id,'reference'=>'TARGET-TEST','plan'=>'monthly',
            'amount'=>100000,'qr_ciphertext'=>'not-needed','status'=>'rejected','review_note'=>'Exact payment review',
            'created_at'=>now(),'updated_at'=>now(),
        ]);
        $n=$this->notice('subscription','qr-rejected-'.$payment,'subscription',true);
        $url=$this->open($n);
        $this->assertStringEndsWith('#notification-payment',$url);
        $this->get($url)->assertOk()->assertSee('TARGET-TEST')->assertSee('Exact payment review');

        $n=$this->notice('trial','ending-0','subscription',true);
        $this->venue->members()->updateExistingPivot($this->owner->id,['role'=>'staff']);
        $this->post($this->viewUrl($n))->assertForbidden();
        $this->assertNull(DB::table('venue_notifications')->where('id',$n->id)->value('read_at'));
    }
}
