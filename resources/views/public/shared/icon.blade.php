<svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
@switch($icon)
@case('shield')<path d="M12 3 5 6v5c0 4.6 2.9 8.3 7 10 4.1-1.7 7-5.4 7-10V6l-7-3Z"/><path d="m9 12 2 2 4-4"/>@break
@case('users')<circle cx="9" cy="8" r="3.5"/><path d="M2.5 20c.4-3.6 3-5.5 6.500-5.500s6.100 1.900 6.500 5.500M16 4.800a3.500 3.500 0 0 1 0 6.400M18 14.800c2 .7 3.200 2.500 3.500 5.200"/>@break
@case('chart')<path d="M4 20V4M4 20h16M8 16v-4M12.500 16V8M17 16v-6"/>@break
@case('book')<path d="M12 6.500C10 5 7 4.500 3.500 4.800v13.500c3.500-.3 6.500.2 8.500 1.700 2-1.500 5-2 8.500-1.700V4.800C17 4.500 14 5 12 6.500Zm0 0V20"/>@break
@case('briefcase')<rect x="3" y="7.500" width="18" height="12" rx="2"/><path d="M8.500 7.500V5.500a1.500 1.500 0 0 1 1.500-1.500h4a1.500 1.500 0 0 1 1.500 1.500v2M3 12.500h18"/>@break
@case('chat')<path d="M20.500 11.500a7.500 7.500 0 0 1-7.500 7.500H4l1.900-3.200A7.500 7.500 0 1 1 20.500 11.500Z"/><path d="M9.500 10h7M9.500 13h4"/>@break
@case('star')<path d="m12 3.500 2.600 5.300 5.900.9-4.300 4.100 1 5.800-5.200-2.700-5.200 2.700 1-5.800-4.300-4.100 5.900-.9L12 3.500Z"/>@break
@case('heart')<path d="M12 20s-7.500-4.600-8.700-9.300C2.500 7.500 4.700 5 7.400 5c1.900 0 3.500 1 4.600 2.800C13.100 6 14.700 5 16.600 5c2.700 0 4.900 2.500 4.100 5.700C19.500 15.400 12 20 12 20Z"/>@break
@case('store')<path d="M4.500 10.500V20h15v-9.500M3 8.500 5 4h14l2 4.500a2.500 2.500 0 0 1-4.500 1.500A2.700 2.700 0 0 1 12 10a2.700 2.700 0 0 1-4.500 0A2.500 2.500 0 0 1 3 8.500ZM9.500 20v-5h5v5"/>@break
@case('phone')<path d="M6.500 3.500h3l1.500 4-2 1.500a12 12 0 0 0 6 6l1.500-2 4 1.500v3a2 2 0 0 1-2.200 2A16.500 16.500 0 0 1 4.500 5.700a2 2 0 0 1 2-2.200Z"/>@break
@case('whatsapp')<path d="M4 20l1.200-4A8.500 8.500 0 1 1 8.300 19L4 20Z"/><path d="M9 8.300c-.6.800-.5 1.800.4 3.200 1 1.500 2.300 2.700 4 3.300 1 .3 1.900 0 2.400-.8l-1.900-1.300-1 .8c-1.100-.5-1.900-1.300-2.400-2.300l.8-1L10.200 8 9 8.300Z"/>@break
@case('mail')<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.500 7 8.500 6 8.500-6"/>@break
@case('user')<circle cx="12" cy="8" r="4"/><path d="M4.500 20.500c.6-4 3.500-6 7.500-6s6.900 2 7.500 6"/>@break
@case('Instagram')<rect x="4" y="4" width="16" height="16" rx="4.500"/><circle cx="12" cy="12" r="3.600"/><path d="M16.700 7.300h.01"/>@break
@case('LinkedIn')<path d="M6.500 10v8M6.500 6.500v.01M10.500 18v-8M10.500 13.500c0-2 1.300-3.500 3.500-3.500s3.500 1.500 3.500 3.500V18"/>@break
@case('YouTube')<rect x="3" y="6" width="18" height="12" rx="3.500"/><path d="m10.500 9.500 4 2.500-4 2.500v-5Z"/>@break
@case('GitHub')<path d="m8.500 8-4 4 4 4M15.500 8l4 4-4 4M13 6l-2 12"/>@break
@case('calendar')<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/>@break
@case('clock')<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>@break
@case('pin')<path d="M12 21c4-4.300 6-7.700 6-10.500a6 6 0 1 0-12 0C6 13.300 8 16.700 12 21Z"/><circle cx="12" cy="10.500" r="2.200"/>@break
@default<circle cx="12" cy="12" r="9"/><path d="m8.500 12.200 2.400 2.400 4.700-5"/>
@endswitch
</svg>
