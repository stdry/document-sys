<!DOCTYPE html>
<html lang="en">
<head>
    <title>{{ $data['title'] ?? 'Approval Request' }}</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
</head>
<body style="padding:0;margin:0;font-family:Inter,Helvetica,Arial,sans-serif;background:#D5D9E2;">
    <div style="background-color:#D5D9E2; min-height:100%; padding:40px 10px;">
        <div style="background-color:#ffffff; padding: 40px; border-radius: 24px; margin:0 auto; max-width: 640px;">
            <p style="color:#181C32; font-size: 28px; font-weight:700; line-height:1.4; margin:0 0 20px 0;">
                Hello, a document is waiting for your approval
            </p>

            <p style="margin:0 0 10px 0; color:#3F4254; line-height:1.6;">
                <strong>Document:</strong> {{ $data['document_name'] ?? $data['file_name'] ?? '-' }}
            </p>

            @if (!empty($data['resolution']))
                <p style="margin:0 0 10px 0; color:#3F4254; line-height:1.6;">
                    <strong>Instructions:</strong> {{ $data['resolution'] }}
                </p>
            @endif

            <p style="margin:0 0 24px 0; color:#3F4254; line-height:1.6;">
                {{ $data['body'] ?? 'Please review and approve this document.' }}
            </p>

            <a href="{{ $data['approval_url'] ?? route('approval.files', $data['share_id']) }}" target="_blank"
               style="background-color:#50cd89; border-radius:6px; display:inline-block; padding:12px 20px; color:#FFFFFF; font-size:14px; font-weight:600; text-decoration:none;">
                Open Approval Page
            </a>

            <p style="margin:24px 0 0 0; color:#7E8299; font-size:12px; line-height:1.6;">
                If the button does not work, open this URL:<br>
                <span style="word-break:break-all;">{{ $data['approval_url'] ?? route('approval.files', $data['share_id']) }}</span>
            </p>

            <p style="margin:30px 0 0 0; color:#A1A5B7; font-size:12px;">&copy; {{ config('app.name', 'Laravel') }}</p>
        </div>
    </div>
</body>
</html>
