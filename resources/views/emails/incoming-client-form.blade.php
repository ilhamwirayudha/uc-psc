<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Formulir Masuk — UC PSC</title>
</head>
<body style="margin:0;padding:0;background-color:#f4f1f9;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#111827;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f4f1f9;padding:28px 16px;">
        <tr>
            <td align="center">
                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:600px;background-color:#ffffff;border-radius:16px;overflow:hidden;border:1px solid #e5d8f6;">
                    {{-- Header Brand UC PSC --}}
                    <tr>
                        <td style="background-color:#4b2380;padding:24px 28px;color:#ffffff;">
                            <div style="font-size:12px;letter-spacing:0.08em;text-transform:uppercase;color:#e9d5ff;font-weight:600;margin-bottom:6px;">
                                Universitas Ciputra Psychological Service Center
                            </div>
                            <h1 style="margin:0;font-size:20px;line-height:1.35;font-weight:700;color:#ffffff;">
                                Formulir Pendaftaran Baru Masuk
                            </h1>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">
                                Halo <strong>{{ $recipient->name }}</strong>,<br>
                                Ada pendaftar baru yang baru saja mengirimkan <strong>{{ $clientForm->form_type_label }}</strong> melalui tautan formulir resmi UC PSC.
                            </p>

                            {{-- Ringkasan Pendaftar --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.55;">
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;width:38%;vertical-align:top;">Nomor Tiket</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:600;font-family:monospace;">{{ $clientForm->ticket_number }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Jenis Formulir</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $clientForm->form_type_label }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Nama Pendaftar</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $clientForm->client_name ?: ($clientForm->client?->name ?? '-') }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">No. HP / WhatsApp</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $clientForm->client_phone ?: ($clientForm->client?->phone ?? '-') }}</td>
                                            </tr>
                                            @if($clientEmail !== '')
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Email Pendaftar</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $clientEmail }}</td>
                                            </tr>
                                            @endif
                                            @if(!empty($clientForm->company_name))
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Perusahaan / Instansi</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $clientForm->company_name }}</td>
                                            </tr>
                                            @endif
                                            @if(!empty($clientForm->service_preference))
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Preferensi Layanan</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;text-transform:capitalize;">{{ $clientForm->service_preference }}</td>
                                            </tr>
                                            @endif
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Waktu Masuk</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $submittedAtFormatted }}</td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Action Buttons --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:18px;">
                                <tr>
                                    <td align="left" style="padding-bottom:10px;">
                                        <a href="{{ $incomingLogUrl }}"
                                           style="display:inline-block;background-color:#4b2380;color:#ffffff;text-decoration:none;font-size:13px;font-weight:600;padding:11px 20px;border-radius:8px;margin-right:8px;">
                                            Buka Formulir di Portal UC PSC
                                        </a>
                                        @if(!empty($clientWhatsappUrl))
                                        <a href="{{ $clientWhatsappUrl }}"
                                           style="display:inline-block;background-color:#059669;color:#ffffff;text-decoration:none;font-size:13px;font-weight:600;padding:11px 18px;border-radius:8px;">
                                            Hubungi via WhatsApp
                                        </a>
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                                Atau lihat profil klien / detail layanan langsung:
                                <a href="{{ $portalDetailUrl }}" style="color:#4b2380;text-decoration:underline;">{{ $portalDetailUrl }}</a>
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 28px;font-size:11px;line-height:1.5;color:#64748b;">
                            Email notifikasi otomatis dari <strong>UC PSC Management System</strong>. Anda dapat mengatur preferensi notifikasi email ini kapan saja melalui menu <strong>Profil Saya → Pengaturan</strong> di portal operasional.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
