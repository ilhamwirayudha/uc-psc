[UC PSC] {{ $categoryLabel }}: {{ $activityLog->title ?: 'Aktivitas Penting' }}

Halo {{ $recipient->name }},

Terdapat pembaruan penting pada kategori {{ $categoryLabel }} di portal operasional UC PSC:

- Aktivitas  : {{ $activityLog->title ?: '-' }}
- User       : {{ $actorDisplayName }}
- Waktu      : {{ $occurredAtFormatted }}
- Keterangan : {{ $activityLog->description ?: '-' }}
@if(!empty($activityLog->reason))
- Alasan     : {{ $activityLog->reason }}
@endif

Lihat detail di portal:
{{ $portalUrl }}

Atur preferensi email notifikasi di:
{{ $settingsUrl }}
