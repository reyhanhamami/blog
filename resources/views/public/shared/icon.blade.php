<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
@switch($icon)
@case('shield')<path d="M12 3 5 6v5c0 4.6 2.9 8.3 7 10 4.1-1.7 7-5.4 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>@break
@case('users')<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.4-3.6 3-5.5 6.500-5.500s6.100 1.900 6.500 5.500M16 4.800a3.500 3.500 0 0 1 0 6.400M18 14.800c2 .7 3.200 2.500 3.500 5.200"/>@break
@case('chart')<path d="M4 20V4M4 20h16M8 16v-4M12.500 16V8M17 16v-6"/>@break
@case('book')<path d="M12 6.500C10 5 7 4.500 3.500 4.800v13.500c3.500-.3 6.500.2 8.500 1.700 2-1.500 5-2 8.500-1.700V4.800C17 4.500 14 5 12 6.500Zm0 0V20"/>@break
@case('briefcase')<rect x="3" y="7.500" width="18" height="12" rx="2"/><path d="M8.500 7.500V5.500a1.500 1.500 0 0 1 1.500-1.500h4a1.500 1.500 0 0 1 1.500 1.500v2M3 12.500h18"/>@break
@case('chat')<path d="M20.500 11.500a7.500 7.500 0 0 1-7.500 7.500H4l1.900-3.200A7.500 7.500 0 1 1 20.500 11.500Z"/><path d="M9.500 10h7M9.500 13h4"/>@break
@case('star')<path d="m12 3.500 2.600 5.300 5.900.9-4.300 4.100 1 5.800-5.200-2.700-5.200 2.700 1-5.800-4.300-4.100 5.900-.9L12 3.500Z"/>@break
@case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/>@break
@case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('pin')<path d="M12 21c4-4.300 6-7.700 6-10.500a6 6 0 1 0-12 0C6 13.300 8 16.700 12 21Z"/><circle cx="12" cy="10.500" r="2.200"/>@break
@default<circle cx="12" cy="12" r="9"/><path d="m8.500 12.200 2.400 2.400 4.700-5"/>
@endswitch
</svg>
