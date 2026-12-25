<?php
// foundryX — Environment Loader & Authenticated Gmail SMTP Mail Service (Zero External Dependencies)
// Reads credentials strictly from environment variables or .env file (never hardcoded).

function fx_load_env(): array {
    static $env = null;
    if ($env !== null) return $env;
    $env = [];
    $envFile = dirname(__DIR__) . '/.env';
    if (is_file($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || strpos($line, '=') === false) continue;
            [$k, $v] = explode('=', $line, 2);
            $env[trim($k)] = trim(trim($v), "\"'");
        }
    }
    return $env;
}

function fx_env(string $key, string $default = ''): string {
    $v = getenv($key);
    if ($v !== false && $v !== '') return $v;
    $fileEnv = fx_load_env();
    return $fileEnv[$key] ?? $default;
}

function fx_ensure_enquiry_table(mysqli $con): void {
    $sqlFile = dirname(__DIR__) . '/migrations/enquiries_v1.sql';
    if (is_file($sqlFile)) {
        foreach (explode(';', file_get_contents($sqlFile)) as $stmt) {
            $stmt = trim($stmt);
            if ($stmt !== '') @$con->query($stmt);
        }
    }
}

function fx_sanitize_header(string $str): string {
    return trim(str_replace(["\r", "\n", "\0"], '', $str));
}

/**
 * Sends an HTML email via authenticated STARTTLS SMTP (e.g. smtp.gmail.com:587).
 * Returns ['ok' => bool, 'status' => 'sent'|'queued'|'failed', 'message' => string]
 */
function fx_smtp_send(string $to, string $subject, string $htmlBody, string $replyTo = ''): array {
    $host = fx_env('MAIL_HOST', 'smtp.gmail.com');
    $port = (int)fx_env('MAIL_PORT', '587');
    $user = fx_env('MAIL_USERNAME', 'foundryx27@gmail.com');
    $pass = fx_env('MAIL_PASSWORD', '');
    $fromAddr = fx_env('MAIL_FROM_ADDRESS', $user);
    $fromName = fx_env('MAIL_FROM_NAME', 'foundryX');

    // Gracefully queue when Gmail App Password is not yet configured
    if ($pass === '') {
        return ['ok' => false, 'status' => 'queued', 'message' => 'SMTP password not configured; saved and queued for retry.'];
    }

    $to = fx_sanitize_header($to);
    $subject = fx_sanitize_header($subject);
    $replyTo = $replyTo !== '' ? fx_sanitize_header($replyTo) : '';

    $sock = @stream_socket_client("tcp://{$host}:{$port}", $errno, $errstr, 8);
    if (!$sock) {
        return ['ok' => false, 'status' => 'failed', 'message' => "SMTP connect failed: $errstr"];
    }
    stream_set_timeout($sock, 8);

    $read = fn() => fgets($sock, 512);
    $readMulti = function () use ($sock) {
        $out = '';
        while (($line = fgets($sock, 512)) !== false) {
            $out .= $line;
            if (isset($line[3]) && $line[3] === ' ') break;
        }
        return $out;
    };
    $cmd = function (string $c, string $expect) use ($sock, $readMulti): bool {
        fwrite($sock, $c . "\r\n");
        $r = $readMulti();
        return strpos($r, $expect) === 0;
    };

    $readMulti();
    if (!$cmd('EHLO localhost', '250')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'EHLO rejected']; }
    if (!$cmd('STARTTLS', '220')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'STARTTLS rejected']; }
    if (!@stream_socket_enable_crypto($sock, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
        fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'TLS negotiation failed'];
    }
    if (!$cmd('EHLO localhost', '250')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'Post-TLS EHLO rejected']; }
    if (!$cmd('AUTH LOGIN', '334')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'AUTH rejected']; }
    if (!$cmd(base64_encode($user), '334')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'Username rejected']; }
    if (!$cmd(base64_encode($pass), '235')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'App Password rejected']; }
    if (!$cmd("MAIL FROM:<{$fromAddr}>", '250')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'MAIL FROM rejected']; }
    if (!$cmd("RCPT TO:<{$to}>", '250')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'RCPT TO rejected']; }
    if (!$cmd('DATA', '354')) { fclose($sock); return ['ok' => false, 'status' => 'failed', 'message' => 'DATA rejected']; }

    $headers = [
        "From: {$fromName} <{$fromAddr}>",
        "To: <{$to}>",
        "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
        'MIME-Version: 1.0',
        'Content-Type: text/html; charset=UTF-8',
        'Date: ' . date('r'),
    ];
    if ($replyTo !== '' && filter_var($replyTo, FILTER_VALIDATE_EMAIL)) {
        $headers[] = "Reply-To: <{$replyTo}>";
    }

    $data = implode("\r\n", $headers) . "\r\n\r\n" . str_replace("\n.", "\n..", $htmlBody) . "\r\n.";
    $ok = $cmd($data, '250');
    fwrite($sock, "QUIT\r\n");
    fclose($sock);

    return $ok
        ? ['ok' => true, 'status' => 'sent', 'message' => 'Delivered via Gmail SMTP.']
        : ['ok' => false, 'status' => 'failed', 'message' => 'Message body rejected by SMTP server.'];
}

function fx_owner_email_html(array $enq, string $dashboardUrl): string {
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    $waText = rawurlencode("Hello {$enq['contact_person']}, thank you for contacting foundryX regarding {$enq['hospital_name']} (Ref: {$enq['enquiry_reference']}).");
    $phoneClean = preg_replace('/\D+/', '', $enq['phone']);
    return '<div style="font-family:Inter,Arial,sans-serif;background:#F6F8FC;padding:24px;">
      <div style="max-width:620px;margin:auto;background:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E4E7EC;">
        <div style="background:#07112B;padding:22px 28px;color:#FFFFFF;">
          <div style="font-size:20px;font-weight:800;">foundry<span style="color:#00BFA5;">X</span></div>
          <div style="font-size:13px;color:#CBD5E1;margin-top:4px;">New Business Enquiry Received</div>
        </div>
        <div style="padding:24px 28px;color:#101828;font-size:14px;line-height:1.6;">
          <p style="margin-top:0;">Hello foundryX Team,</p>
          <p>A new enquiry has been submitted through your website.</p>
          <table cellpadding="7" style="width:100%;border-collapse:collapse;font-size:13px;margin:16px 0;">
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;width:40%;">Enquiry ID</td><td style="border-bottom:1px solid #E4E7EC;font-weight:700;">' . $e($enq['enquiry_reference']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Enquiry Type</td><td style="border-bottom:1px solid #E4E7EC;font-weight:700;">' . $e($enq['enquiry_type']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Hospital Name</td><td style="border-bottom:1px solid #E4E7EC;font-weight:700;">' . $e($enq['hospital_name']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Contact Person</td><td style="border-bottom:1px solid #E4E7EC;">' . $e($enq['contact_person']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Email</td><td style="border-bottom:1px solid #E4E7EC;">' . $e($enq['email']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Phone</td><td style="border-bottom:1px solid #E4E7EC;">' . $e($enq['phone']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Location</td><td style="border-bottom:1px solid #E4E7EC;">' . $e(trim($enq['city'] . ', ' . $enq['state'], ', ')) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Size</td><td style="border-bottom:1px solid #E4E7EC;">' . $e($enq['doctor_count'] ?: '—') . ' doctors / ' . $e($enq['bed_count'] ?: '—') . ' beds / ' . $e($enq['branch_count'] ?: 1) . ' branch(es)</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Interested Plan</td><td style="border-bottom:1px solid #E4E7EC;font-weight:700;">' . $e($enq['interested_plan']) . '</td></tr>
            <tr><td style="border-bottom:1px solid #E4E7EC;color:#667085;">Preferred Demo</td><td style="border-bottom:1px solid #E4E7EC;">' . $e(trim(($enq['preferred_demo_date'] ?: '—') . ' ' . ($enq['preferred_demo_time'] ?: ''))) . '</td></tr>
            <tr><td style="color:#667085;">Requirements</td><td>' . nl2br($e($enq['notes'] ?: '—')) . '</td></tr>
          </table>
          <div style="margin-top:20px;">
            <a href="mailto:' . $e($enq['email']) . '" style="display:inline-block;background:#155DFC;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;margin-right:6px;">Reply by Email</a>
            <a href="tel:' . $e($phoneClean) . '" style="display:inline-block;background:#07112B;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;margin-right:6px;">Call Customer</a>
            <a href="https://wa.me/' . $e($phoneClean) . '?text=' . $waText . '" style="display:inline-block;background:#00BFA5;color:#fff;padding:10px 16px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;margin-right:6px;">Open WhatsApp</a>
            <a href="' . $e($dashboardUrl) . '" style="display:inline-block;background:#EEF2FF;color:#155DFC;padding:10px 16px;border-radius:8px;text-decoration:none;font-size:13px;font-weight:600;">View in Dashboard</a>
          </div>
        </div>
      </div>
    </div>';
}

function fx_customer_email_html(array $enq): string {
    $e = fn($s) => htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
    return '<div style="font-family:Inter,Arial,sans-serif;background:#F6F8FC;padding:24px;">
      <div style="max-width:600px;margin:auto;background:#FFFFFF;border-radius:16px;overflow:hidden;border:1px solid #E4E7EC;">
        <div style="background:#07112B;padding:22px 28px;color:#FFFFFF;">
          <div style="font-size:20px;font-weight:800;">foundry<span style="color:#00BFA5;">X</span></div>
          <div style="font-size:12px;color:#CBD5E1;margin-top:3px;">Smarter Healthcare. Seamless Automation.</div>
        </div>
        <div style="padding:24px 28px;color:#101828;font-size:14px;line-height:1.65;">
          <p>Dear <strong>' . $e($enq['contact_person']) . '</strong>,</p>
          <p>Thank you for your interest in foundryX, our Hospital Automation and Management Platform.</p>
          <p>We have successfully received your request for <strong>' . $e($enq['enquiry_type']) . '</strong> regarding <strong>' . $e($enq['hospital_name']) . '</strong>.</p>
          <div style="background:#EEF2FF;padding:14px 18px;border-radius:12px;margin:18px 0;font-weight:700;color:#155DFC;">
            Your Enquiry Reference: ' . $e($enq['enquiry_reference']) . '
          </div>
          <p>Our team will review your requirements and contact you to discuss the most suitable solution for your healthcare organization.</p>
          <p style="font-size:13px;color:#667085;">For immediate assistance:<br>Email: <strong>foundryx27@gmail.com</strong><br>Phone: <strong>+91 7676299021</strong></p>
          <p style="margin-bottom:0;">Warm regards,<br><strong>Team foundryX</strong><br><span style="color:#667085;font-size:12px;">Smarter Healthcare. Seamless Automation.</span></p>
        </div>
      </div>
    </div>';
}
