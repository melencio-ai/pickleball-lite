<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\OpenPlayRegistration;
use App\Models\User;
use App\Models\Venue;
use Illuminate\Support\Facades\DB;

final class NotificationTargets
{
    // Event keys are durable, typed record references already stored for every
    // recipient. Decode only known category/key combinations; never trust a URL
    // or record identifier supplied by the client.
    public static function describe(object $record): array
    {
        $prefix = $record->venue_id.':'.$record->category.':';
        $key = str_starts_with($record->event_key, $prefix) ? substr($record->event_key, strlen($prefix)) : '';
        $category = $record->category;
        if (($category === 'booking' && preg_match('/^(created|cancelled)-([1-9]\d*)$/D', $key, $m))
            || ($category === 'payment' && preg_match('/^booking-(pending|paid|expired)-([1-9]\d*)$/D', $key, $m))) {
            return ['kind'=>'booking', 'id'=>(int)$m[2], 'focus'=>$m[1] === 'pending' ? 'payment' : null,
                'label'=>$m[1] === 'pending' ? 'Review payment' : 'View booking'];
        }
        if (($category === 'open_play' && preg_match('/^(registered|cancelled)-([1-9]\d*)$/D', $key, $m))
            || ($category === 'payment' && preg_match('/^open-play-(pending|paid|expired)-([1-9]\d*)$/D', $key, $m))) {
            return ['kind'=>'player', 'id'=>(int)$m[2], 'focus'=>$m[1] === 'pending' ? 'payment' : null,
                'label'=>$m[1] === 'pending' ? 'Review payment' : 'View player'];
        }
        if ($category === 'open_play' && preg_match('/^session-cancelled-([1-9]\d*)$/D', $key, $m)) {
            return ['kind'=>'session', 'id'=>(int)$m[1], 'label'=>'View session'];
        }
        if ($category === 'account' && preg_match('/^invite-accepted-([1-9]\d*)$/D', $key, $m)) {
            return ['kind'=>'member', 'id'=>(int)$m[1], 'label'=>'View member'];
        }
        if ($category === 'subscription' && preg_match('/^qr-(approved|rejected)-([1-9]\d*)$/D', $key, $m)) {
            return ['kind'=>'subscription_payment', 'id'=>(int)$m[2], 'label'=>'View payment'];
        }
        if ($category === 'subscription' && str_starts_with($key, 'rewards-')) {
            if (preg_match('/^rewards-earned-(testimonial|streak_100|streak_300)$/D', $key, $m)) {
                return ['kind'=>'reward_milestone', 'milestone'=>$m[1], 'label'=>'View reward'];
            }
            if (preg_match('/^rewards-(applied|revoked)-([1-9]\d*)$/D', $key, $m)) {
                return ['kind'=>'reward_grant', 'id'=>(int)$m[2], 'label'=>'View reward'];
            }
            if (str_starts_with($key, 'rewards-testimonial-')) {
                return ['kind'=>'testimonial', 'label'=>'View testimonial'];
            }
            return ['kind'=>'rewards', 'label'=>'View rewards'];
        }
        if ($category === 'promotion' && $key === 'first-year') {
            return ['kind'=>'promotion', 'label'=>'View offer'];
        }
        return match($record->destination) {
            'subscription'=>['kind'=>'subscription','label'=>'View subscription'],
            'rewards'=>['kind'=>'rewards','label'=>'View rewards'],
            'open-play'=>['kind'=>'open_play','label'=>'View Open Play'],
            'settings'=>['kind'=>'settings','label'=>'View settings'],
            default=>['kind'=>'calendar','label'=>'View calendar'],
        };
    }

    public static function resolve(object $record, User $user): array
    {
        $venue = $user->venues()->where('venues.id', $record->venue_id)->first();
        abort_unless($venue && in_array($venue->pivot->role, ['owner','manager','staff'], true), 404);
        $target = self::describe($record);
        $kind = $target['kind'];
        $id = $target['id'] ?? null;
        $route = fn(string $name, array $params = []) => VenueContext::url($name, $params, venue: $venue);
        $missing = fn(string $url) => ['url'=>$url, 'notice'=>'The original item is no longer available. You can review the remaining records here.'];
        $found = fn(string $url) => ['url'=>$url, 'notice'=>null];

        if ($kind === 'booking') {
            $booking = Booking::whereIn('court_id', $venue->courts()->select('id'))->find($id);
            if (!$booking) return $missing($route('staff.calendar'));
            return $found($route('staff.calendar', [
                'date'=>$booking->starts_at->setTimezone($venue->timezone)->toDateString(),
                'action'=>'booking', 'record'=>$booking->id, 'focus'=>$target['focus'],
            ]));
        }
        if ($kind === 'player') {
            $player = OpenPlayRegistration::whereIn('open_play_session_id', $venue->openPlaySessions()->select('id'))->find($id);
            if (!$player) return $missing($route('staff.open-play'));
            return $found($route('staff.open-play.show', [
                'session'=>$player->open_play_session_id, 'registration'=>$player->id, 'focus'=>$target['focus'],
            ]).'#registration-'.$player->id);
        }
        if ($kind === 'session') {
            $session = $venue->openPlaySessions()->find($id);
            return $session ? $found($route('staff.open-play.show', ['session'=>$session->id])) : $missing($route('staff.open-play'));
        }
        if ($kind === 'open_play') return $found($route('staff.open-play'));
        if ($kind === 'calendar') return $found($route('staff.calendar'));

        // Recheck current role even for a notification delivered before a role change.
        abort_unless($venue->pivot->role === 'owner', 403);
        if ($kind === 'member') {
            $invite = DB::table('venue_invitations')->where('venue_id', $venue->id)->whereNotNull('accepted_at')->where('id', $id)->first();
            $member = $invite ? $venue->members()->wherePivotIn('role',['staff','manager'])
                ->whereRaw('LOWER(users.email) = ?', [strtolower($invite->email)])->first() : null;
            return $member ? $found($route('settings').'#member-'.$member->id) : $missing($route('settings').'#staff-access');
        }
        if ($kind === 'settings') return $found($route('settings').'#staff-access');
        $sub = TrialAccess::subscription($venue);
        if ($kind === 'subscription_payment') {
            $payment = $sub ? DB::table('subscription_payment_requests')->where('venue_subscription_id', $sub->id)->where('id',$id)->first() : null;
            return $payment ? $found($route('settings.subscription', ['payment_request'=>$payment->id]).'#notification-payment')
                : $missing($route('settings.subscription').'#subscription-plans');
        }
        if ($kind === 'promotion') {
            return SubscriptionPlans::eligible($venue, $sub, $user)
                ? $found($route('settings.subscription').'#special-offer')
                : ['url'=>$route('settings.subscription').'#subscription-plans','notice'=>'This special offer is no longer available. Review your current subscription options.'];
        }
        if ($kind === 'subscription') {
            return $found($route('settings.subscription').'#subscription-status');
        }
        if (!PlatformRewards::visible($venue, $sub)) return $missing($route('settings.subscription'));
        if ($kind === 'reward_milestone' || $kind === 'reward_grant') {
            $grant = DB::table('venue_reward_grants')->where('venue_id', $venue->id)
                ->when($kind === 'reward_milestone', fn($q) => $q->where('milestone', $target['milestone']), fn($q) => $q->where('id', $id))->first();
            return $grant ? $found($route('settings.rewards').'#reward-'.$grant->id) : $missing($route('settings.rewards').'#reward-credits');
        }
        return $found($route('settings.rewards').($kind === 'testimonial' ? '#reward-testimonial' : '#reward-streak'));
    }
}
