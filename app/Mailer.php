<?php
final class Mailer
{
    private $socket = null;
    private int $timeout = 15;
    private array $transcript = [];

    public static function send(array $message): array
    {
        $enabled = Settings::bool('smtp_enabled', false);
        if (!$enabled) return ['ok'=>false,'error'=>'SMTP is disabled in Website Settings.'];
        $mailer = new self();
        try { return ['ok'=>true,'message_id'=>$mailer->smtpSend($message)]; }
        catch (Throwable $e) { return ['ok'=>false,'error'=>$e->getMessage()]; }
    }

    private function smtpSend(array $m): string
    {
        $host=Settings::get('smtp_host'); $port=(int)Settings::get('smtp_port','587');
        $enc=strtolower(Settings::get('smtp_encryption','tls')); $this->timeout=max(5,(int)Settings::get('smtp_timeout','15'));
        if ($host==='') throw new RuntimeException('SMTP host is empty.');
        $transport=$enc==='ssl'?'ssl://':''; $errno=0;$errstr='';
        $context=stream_context_create(['ssl'=>['verify_peer'=>Settings::bool('smtp_verify_peer',true),'verify_peer_name'=>Settings::bool('smtp_verify_peer',true),'allow_self_signed'=>!Settings::bool('smtp_verify_peer',true)]]);
        $this->socket=@stream_socket_client($transport.$host.':'.$port,$errno,$errstr,$this->timeout,STREAM_CLIENT_CONNECT,$context);
        if (!$this->socket) throw new RuntimeException("SMTP connection failed: {$errstr} ({$errno})");
        stream_set_timeout($this->socket,$this->timeout); $this->expect([220]);
        $hostname=$_SERVER['SERVER_NAME']??'localhost'; $this->command('EHLO '.$hostname,[250]);
        if ($enc==='tls') { $this->command('STARTTLS',[220]); if (!stream_socket_enable_crypto($this->socket,true,STREAM_CRYPTO_METHOD_TLS_CLIENT)) throw new RuntimeException('Unable to start TLS encryption.'); $this->command('EHLO '.$hostname,[250]); }
        $user=Settings::get('smtp_username'); $pass=Settings::secret('smtp_password');
        if ($user!=='') { $this->command('AUTH LOGIN',[334]); $this->command(base64_encode($user),[334]); $this->command(base64_encode($pass),[235]); }
        $fromEmail=$m['from_email']??Settings::get('smtp_from_email',Settings::get('contact_email'));
        $fromName=$m['from_name']??Settings::get('smtp_from_name',Settings::get('site_name','Virtual Learning College'));
        $to=$m['to']??[]; if (is_string($to)) $to=array_values(array_filter(array_map('trim',explode(',',$to))));
        if (!$to) throw new RuntimeException('No email recipient configured.');
        $this->command('MAIL FROM:<'.$fromEmail.'>',[250]); foreach($to as $addr) $this->command('RCPT TO:<'.$addr.'>',[250,251]);
        $this->command('DATA',[354]);
        $boundary='b'.bin2hex(random_bytes(12)); $subject=$m['subject']??'Website message'; $html=$m['html']??''; $text=$m['text']??strip_tags(str_replace(['<br>','<br/>','<br />'],"\n",$html));
        $headers=[
            'Date: '.date(DATE_RFC2822),'Message-ID: <'.bin2hex(random_bytes(12)).'@'.$hostname.'>','From: '.$this->encodeHeader($fromName).' <'.$fromEmail.'>',
            'To: '.implode(', ',$to),'Subject: '.$this->encodeHeader($subject),'MIME-Version: 1.0','Content-Type: multipart/alternative; boundary="'.$boundary.'"'
        ];
        if (!empty($m['reply_to'])) $headers[]='Reply-To: '.$m['reply_to'];
        $body="--{$boundary}\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n{$text}\r\n";
        $body.="--{$boundary}\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: 8bit\r\n\r\n{$html}\r\n--{$boundary}--\r\n";
        $data=implode("\r\n",$headers)."\r\n\r\n".$body; $data=preg_replace('/\r?\n\./',"\r\n..",$data); fwrite($this->socket,$data."\r\n.\r\n"); $this->expect([250]);
        $this->command('QUIT',[221]); fclose($this->socket); $this->socket=null;
        return trim($headers[1], 'Message-ID: ');
    }
    private function encodeHeader(string $s): string { return preg_match('/[^\x20-\x7E]/',$s) ? '=?UTF-8?B?'.base64_encode($s).'?=' : $s; }
    private function command(string $cmd,array $codes): string { fwrite($this->socket,$cmd."\r\n"); return $this->expect($codes); }
    private function expect(array $codes): string {
        $response=''; do { $line=fgets($this->socket,515); if ($line===false) throw new RuntimeException('SMTP server stopped responding.'); $response.=$line; } while(isset($line[3])&&$line[3]==='-');
        $code=(int)substr($response,0,3); if(!in_array($code,$codes,true)) throw new RuntimeException('SMTP error '.$code.': '.trim($response)); return $response;
    }
}
