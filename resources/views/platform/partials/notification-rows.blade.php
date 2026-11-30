@forelse($records as $record)
    @php($target=\App\Services\NotificationTargets::describe($record))
    <article class="notification-row {{ $record->read_at?'':'unread' }}" data-notification-record="{{ $record->id }}">
        <form method="post" action="{{ route('app.notifications.view',$record->id) }}" class="notification-view-form">
            @csrf
            <button type="submit" class="notification-view" aria-label="{{ $target['label'] }}: {{ $record->title }}" data-notification-view>
                <span class="notification-icon"><x-booking-icon name="{{ match($record->category){'booking'=>'calendar-days','payment'=>'qr-code','open_play'=>'users',default=>'circle-alert'} }}"/></span>
                <span class="notification-content">
                    <strong>{{ $record->title }}</strong>
                    <span class="notification-message">{{ $record->message }}</span>
                    <small>{{ $record->venue_name }} · {{ \Carbon\CarbonImmutable::parse($record->created_at)->diffForHumans() }}</small>
                    <span class="notification-view-label">{{ $target['label'] }} <x-booking-icon name="chevron-right"/></span>
                </span>
            </button>
        </form>
        @unless($record->read_at)<form method="post" action="{{ route('app.notifications.read',$record->id) }}" data-notification-action>@csrf<button class="secondary small" aria-label="Mark notification as read">Mark read</button></form>@endunless
    </article>
@empty
    <p class="muted">You're all caught up. Notifications will appear here.</p>
@endforelse
