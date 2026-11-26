UNIVERSITAS CIPUTRA PSYCHOLOGICAL SERVICE CENTER (UC PSC)
=========================================================

Halo {{ $recipient->name }},

Ada formulir pendaftaran baru yang masuk ke sistem UC PSC:

- Nomor Tiket        : {{ $clientForm->ticket_number }}
- Jenis Formulir     : {{ $clientForm->form_type_label }}
- Nama Pendaftar     : {{ $clientForm->client_name ?: ($clientForm->client?->name ?? '-') }}
- No. HP / WhatsApp  : {{ $clientForm->client_phone ?: ($clientForm->client?->phone ?? '-') }}
@if($clientEmail !== '')
- Email Pendaftar    : {{ $clientEmail }}
@endif
@if(!empty($clientForm->company_name))
- Perusahaan         : {{ $clientForm->company_name }}
@endif
- Preferensi Layanan : {{ ucfirst((string) ($clientForm->service_preference ?: 'Offline')) }}
- Waktu Masuk        : {{ $submittedAtFormatted }}

Tautan Cepat:
- Buka di Portal UC PSC : {{ $portalDetailUrl }}
@if(!empty($clientWhatsappUrl))
- Hubungi via WhatsApp  : {{ $clientWhatsappUrl }}
@endif
- Log Formulir Masuk    : {{ $incomingLogUrl }}

--
Email notifikasi otomatis dari UC PSC Management System.
Atur preferensi notifikasi email Anda di menu Profil Saya -> Pengaturan.
