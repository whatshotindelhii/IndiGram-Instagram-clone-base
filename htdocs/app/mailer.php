<?php
declare(strict_types=1);

/** Mail configuration is written by the Super Admin console to config/mail.local.php.
 * The file is denied by the site's /config/ web access rule and is never rendered in admin UI.
 */
function indigram_mail_config(): array {
    $path = __DIR__ . '/../config/mail.local.php';
    if (!is_file($path)) return [];
    $cfg = require $path;
    return is_array($cfg) ? $cfg : [];
}

function indigram_smtp_read($fp): string {
    $response = '';
    while (($line = fgets($fp, 515)) !== false) {
        $response .= $line;
        if (strlen($line) < 4 || $line[3] === ' ') break;
    }
    return $response;
}
function indigram_smtp_command($fp, string $command): string {
    if (fwrite($fp, $command . "\r\n") === false) return '';
    return indigram_smtp_read($fp);
}
function indigram_smtp_ok(string $response, array $codes): bool {
    return in_array((int)substr($response, 0, 3), $codes, true);
}

/** Returns a safe diagnostic message; never returns credentials or OTP contents. */
function send_email_diagnostic(string $to, string $subject, string $html): array {
    $m = indigram_mail_config();
    foreach (['host','port','encryption','username','password','from_email','from_name'] as $key) {
        if (!isset($m[$key]) || trim((string)$m[$key]) === '') {
            return ['ok'=>false,'message'=>'Mail settings incomplete. Open Admin → Email / OTP settings.'];
        }
    }
    if (empty($m['enabled'])) return ['ok'=>false,'message'=>'Email delivery is disabled in Admin → Email / OTP settings.'];
    if (!filter_var($to, FILTER_VALIDATE_EMAIL) || !filter_var((string)$m['from_email'], FILTER_VALIDATE_EMAIL)) {
        return ['ok'=>false,'message'=>'Recipient or sender email address is invalid.'];
    }
    $host = (string)$m['host']; $port = (int)$m['port']; $encryption = (string)$m['encryption'];
    if (!in_array($encryption, ['tls','ssl','none'], true) || $port < 1 || $port > 65535) {
        return ['ok'=>false,'message'=>'SMTP encryption or port setting is invalid.'];
    }
    $remote = ($encryption === 'ssl' ? 'ssl://' : '') . $host . ':' . $port;
    $context = stream_context_create(['ssl'=>['verify_peer'=>true,'verify_peer_name'=>true,'SNI_enabled'=>true]]);
    $fp = @stream_socket_client($remote, $errno, $errstr, 12, STREAM_CLIENT_CONNECT, $context);
    if (!$fp) return ['ok'=>false,'message'=>"SMTP connection failed ({$errno}). Hosting may block outbound SMTP or DNS."];
    stream_set_timeout($fp, 12);
    try {
        $r = indigram_smtp_read($fp);
        if (!indigram_smtp_ok($r,[220])) return ['ok'=>false,'message'=>'SMTP server did not send a greeting.'];
        $r = indigram_smtp_command($fp, 'EHLO indigram.local');
        if (!indigram_smtp_ok($r,[250])) return ['ok'=>false,'message'=>'SMTP EHLO handshake failed.'];
        if ($encryption === 'tls') {
            $r = indigram_smtp_command($fp,'STARTTLS');
            if (!indigram_smtp_ok($r,[220]) || !@stream_socket_enable_crypto($fp,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                return ['ok'=>false,'message'=>'STARTTLS failed. Check port 587 and TLS support on hosting.'];
            }
            $r = indigram_smtp_command($fp,'EHLO indigram.local');
            if (!indigram_smtp_ok($r,[250])) return ['ok'=>false,'message'=>'SMTP secure handshake failed after STARTTLS.'];
        }
        $r = indigram_smtp_command($fp,'AUTH LOGIN');
        if (!indigram_smtp_ok($r,[334])) return ['ok'=>false,'message'=>'SMTP authentication method was rejected by the provider.'];
        $r = indigram_smtp_command($fp,base64_encode((string)$m['username']));
        if (!indigram_smtp_ok($r,[334])) return ['ok'=>false,'message'=>'SMTP username was rejected.'];
        $r = indigram_smtp_command($fp,base64_encode((string)$m['password']));
        if (!indigram_smtp_ok($r,[235])) return ['ok'=>false,'message'=>'SMTP login failed. For Gmail, use a newly generated 16-character App Password, not your normal password.'];
        $from = preg_replace('/[\r\n<>]/','',(string)$m['from_email']);
        $toSafe = preg_replace('/[\r\n<>]/','',$to);
        $r = indigram_smtp_command($fp,'MAIL FROM:<'.$from.'>');
        if (!indigram_smtp_ok($r,[250])) return ['ok'=>false,'message'=>'SMTP sender address was rejected.'];
        $r = indigram_smtp_command($fp,'RCPT TO:<'.$toSafe.'>');
        if (!indigram_smtp_ok($r,[250,251])) return ['ok'=>false,'message'=>'SMTP recipient was rejected by the provider.'];
        $r = indigram_smtp_command($fp,'DATA');
        if (!indigram_smtp_ok($r,[354])) return ['ok'=>false,'message'=>'SMTP server refused the message data.'];
        $clean = static function(string $v): string { return trim(str_replace(["\r","\n"],'',$v)); };
        $fromName = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($clean((string)$m['from_name'])) : $clean((string)$m['from_name']);
        $subj = function_exists('mb_encode_mimeheader') ? mb_encode_mimeheader($clean($subject)) : $clean($subject);
        $body = "From: {$fromName} <{$from}>\nTo: <{$toSafe}>\nSubject: {$subj}\nMIME-Version: 1.0\nContent-Type: text/html; charset=UTF-8\n\n";
        $body .= preg_replace('/(?m)^\./','..',str_replace(["\r\n","\r"],"\n",$html));
        $body = str_replace("\n","\r\n",$body)."\r\n.\r\n";
        fwrite($fp,$body); $r=indigram_smtp_read($fp);
        if (!indigram_smtp_ok($r,[250])) return ['ok'=>false,'message'=>'SMTP accepted the connection but rejected the email payload.'];
        indigram_smtp_command($fp,'QUIT');
        return ['ok'=>true,'message'=>'SMTP accepted the test email. Check Inbox and Spam.'];
    } catch (Throwable $e) {
        return ['ok'=>false,'message'=>'SMTP transaction failed. Check the host error log and provider security settings.'];
    } finally {
        if (is_resource($fp)) fclose($fp);
    }
}
function send_email(string $to, string $subject, string $html): bool {
    $result = send_email_diagnostic($to,$subject,$html);
    if (!$result['ok']) error_log('IndiGram mail: '.$result['message']);
    return (bool)$result['ok'];
}
function send_otp_email(string $to, string $otp, string $purpose): bool {
    $label = $purpose === 'register' ? 'Verify your IndiGram email' : 'IndiGram password reset code';
    $html = '<div style="font-family:Arial,sans-serif;max-width:520px;margin:auto;padding:28px;color:#172554">'
      .'<h1>IndiGram</h1><p>INDIAN CONNECT</p><h2>'.htmlspecialchars($label,ENT_QUOTES,'UTF-8').'</h2>'
      .'<p>Your verification code is:</p><div style="font-size:32px;font-weight:bold;letter-spacing:8px;padding:18px;background:#f1f5f9;text-align:center">'.htmlspecialchars($otp,ENT_QUOTES,'UTF-8').'</div>'
      .'<p>This code expires in 15 minutes. Do not share it with anyone.</p><p>If you did not request this code, you can ignore this email.</p></div>';
    return send_email($to, $label, $html);
}
