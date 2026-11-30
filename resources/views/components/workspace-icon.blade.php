@props(['name'])
<svg class="workspace-icon" viewBox="0 0 24 24" width="19" height="19" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false">
@switch($name)
@case('panels')<rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 8h18M9 8v13"/>@break
@case('sliders')<path d="M4 7h4m4 0h8M4 17h8m4 0h4"/><circle cx="10" cy="7" r="2"/><circle cx="14" cy="17" r="2"/>@break
@case('external')<path d="M13 5h6v6m0-6-9 9m0-9H5v14h14v-5"/>@break
@case('chevrons')<path d="m8 9 4-4 4 4m-8 6 4 4 4-4"/>@break
@case('check')<path d="m5 12 4 4L19 6"/>@break
@case('gift')<rect x="3" y="8" width="18" height="4" rx="1"/><path d="M5 12v9h14v-9M12 8v13M12 8H8.5A2.5 2.5 0 1 1 11 5.5L12 8Zm0 0h3.5A2.5 2.5 0 1 0 13 5.5L12 8Z"/>@break
@case('flame')<path d="M12 22c-4.4 0-7-2.7-7-6.6 0-3.1 2-5.5 4.5-7.7-.4 3 1.2 3.9 1.2 3.9S15 8.5 13 2c4.4 3.7 6 8.6 6 13.4 0 3.9-2.6 6.6-7 6.6Z"/><path d="M12 22c-1.9 0-3-1.4-3-3.1 0-1.6 1.4-2.9 3-4.2 1.6 1.3 3 2.6 3 4.2 0 1.7-1.1 3.1-3 3.1Z"/>@break
@case('mail')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3 7 9 6 9-6"/>@break
@case('play')<path d="m8 5 12 7-12 7V5z"/>@break
@case('chevron-down')<path d="m6 9 6 6 6-6"/>@break
@case('more')<circle cx="5" cy="12" r="1.5"/><circle cx="12" cy="12" r="1.5"/><circle cx="19" cy="12" r="1.5"/>@break
@case('calendar-days')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h.01M12 14h.01M16 14h.01M8 17h.01M12 17h.01M16 17h.01"/>@break
@case('layout-dashboard')<rect x="3" y="3" width="7" height="9" rx="1"/><rect x="14" y="3" width="7" height="5" rx="1"/><rect x="14" y="12" width="7" height="9" rx="1"/><rect x="3" y="16" width="7" height="5" rx="1"/>@break
@case('menu')<path d="M4 6h16M4 12h16M4 18h16"/>@break
@case('bell')<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>@break
@case('user')<circle cx="12" cy="8" r="3.5"/><path d="M4 21v-2a6 6 0 0 1 6-6h4a6 6 0 0 1 6 6v2"/>@break
@case('grid')<rect x="3" y="3" width="7" height="7" rx="1"/><rect x="14" y="3" width="7" height="7" rx="1"/><rect x="3" y="14" width="7" height="7" rx="1"/><rect x="14" y="14" width="7" height="7" rx="1"/>@break
@case('shield')<path d="m12 3 8 3v6c0 5-4 8-8 10-4-2-8-5-8-10V6zM9 12l2 2 4-5"/>@break
@case('file')<path d="M5 3h10l4 4v14H5zM14 3v5h5M8 12h8m-8 4h8"/>@break
@case('building')<rect x="5" y="3" width="14" height="18" rx="1"/><path d="M9 7h.1M15 7h.1M9 11h.1M15 11h.1M10 21v-5h4v5"/>@break
@case('globe')<circle cx="12" cy="12" r="9"/><ellipse cx="12" cy="12" rx="4" ry="9"/><path d="M3 12h18"/>@break
@case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4m10-4v4M3 10h18M8 14h2m4 0h2"/>@break
@case('users')<circle cx="9" cy="7" r="3"/><path d="M2 20v-3a5 5 0 0 1 5-5h4a5 5 0 0 1 5 5v3M16 4a3 3 0 0 1 0 6m2 3a5 5 0 0 1 4 4v3"/>@break
@case('card')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="M3 9h18M7 15h4"/>@break
@case('settings')<path d="M9.84 4.92L10.3 2.35H13.7L14.16 4.92L17.05 6.59L19.51 5.7L21.21 8.65L19.21 10.34V13.66L21.21 15.35L19.51 18.3L17.05 17.41L14.16 19.08L13.7 21.65H10.3L9.84 19.08L6.95 17.41L4.49 18.3L2.79 15.35L4.79 13.66V10.34L2.79 8.65L4.49 5.7L6.95 6.59Z"/><circle cx="12" cy="12" r="3.3"/>@break
@case('logout')<path d="M10 3H4v18h6M9 12h12m-4-4 4 4-4 4"/>@break
@case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@endswitch
</svg>
