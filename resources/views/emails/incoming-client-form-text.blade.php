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
@if(!empty($clientForm->service_preference))
- Preferensi Layanan : {{ ucfirst((string) $clientForm->service_preference) }}
@endif
- Waktu Masuk        : {{ $submittedAtFormatted }}

Tautan Cepat:
- Buka Formulir di Portal UC PSC : {{ $incomingLogUrl }}
@if(!empty($clientWhatsappUrl))
- Hubungi via WhatsApp           : {{ $clientWhatsappUrl }}
@endif
- Profil Klien / Detail Layanan  : {{ $portalDetailUrl }}

--
Email notifikasi otomatis dari UC PSC Management System.
Atur preferensi notifikasi email Anda di menu Profil Saya -> Pengaturan.
