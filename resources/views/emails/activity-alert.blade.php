<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Aktivitas — UC PSC</title>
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
                                UC PSC · {{ $categoryLabel }}
                            </div>
                            <h1 style="margin:0;font-size:20px;line-height:1.35;font-weight:700;color:#ffffff;">
                                {{ $activityLog->title ?: 'Aktivitas Penting Tercatat' }}
                            </h1>
                        </td>
                    </tr>

                    {{-- Body --}}
                    <tr>
                        <td style="padding:26px 28px;">
                            <p style="margin:0 0 16px;font-size:14px;line-height:1.6;color:#334155;">
                                Halo <strong>{{ $recipient->name }}</strong>,<br>
                                Terdapat pembaruan penting pada kategori <strong>{{ $categoryLabel }}</strong> di portal operasional UC PSC.
                            </p>

                            {{-- Ringkasan Aktivitas --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="background-color:#f8fafc;border:1px solid #e2e8f0;border-radius:12px;margin-bottom:22px;">
                                <tr>
                                    <td style="padding:16px 18px;">
                                        <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="font-size:13px;line-height:1.55;">
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;width:36%;vertical-align:top;">Kategori</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:600;">{{ $categoryLabel }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Aktivitas</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $activityLog->title ?: '-' }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">User</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $actorDisplayName }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Waktu</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $occurredAtFormatted }}</td>
                                            </tr>
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Keterangan</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $activityLog->description ?: '-' }}</td>
                                            </tr>
                                            @if(!empty($activityLog->reason))
                                            <tr>
                                                <td style="padding:4px 0;color:#64748b;vertical-align:top;">Alasan Audit</td>
                                                <td style="padding:4px 0;color:#0f172a;font-weight:500;">{{ $activityLog->reason }}</td>
                                            </tr>
                                            @endif
                                        </table>
                                    </td>
                                </tr>
                            </table>

                            {{-- Action Button --}}
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="margin-bottom:18px;">
                                <tr>
                                    <td align="left">
                                        <a href="{{ $portalUrl }}"
                                           style="display:inline-block;background-color:#4b2380;color:#ffffff;text-decoration:none;font-size:13px;font-weight:600;padding:11px 20px;border-radius:8px;">
                                            Lihat di Log Aktivitas UC PSC
                                        </a>
                                    </td>
                                </tr>
                            </table>

                            <p style="margin:0;font-size:12px;line-height:1.6;color:#64748b;">
                                Ingin mengubah kategori email notifikasi yang Anda terima? Atur kapan saja di
                                <a href="{{ $settingsUrl }}" style="color:#4b2380;text-decoration:underline;">Profil Saya → Pengaturan</a>.
                            </p>
                        </td>
                    </tr>

                    {{-- Footer --}}
                    <tr>
                        <td style="background-color:#f8fafc;border-top:1px solid #e2e8f0;padding:16px 28px;font-size:11px;line-height:1.5;color:#64748b;">
                            Email notifikasi otomatis dari <strong>UC PSC Management System</strong>.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
