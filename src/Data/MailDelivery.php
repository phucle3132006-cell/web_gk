<?php
declare(strict_types=1);

final class MailDelivery
{
    public function __construct(private string $root) {}

    public function sendCode(string $recipient, string $code): void
    {
        if (getenv('MAIL_MODE') === 'local') {
            $directory = $this->root . '/var';
            if (!is_dir($directory)) {
                mkdir($directory, 0700, true);
            }
            if (file_put_contents($directory . '/mail.log', "$recipient $code\n", FILE_APPEND | LOCK_EX) === false) {
                throw new DomainException('Không ghi được hộp thư thử nghiệm.');
            }
            return;
        }
        $from = getenv('SMTP_USER');
        $secret = getenv('SMTP_PASSWORD');
        if (!$from || !$secret || !filter_var($from, FILTER_VALIDATE_EMAIL)) {
            throw new DomainException('Dịch vụ gửi Gmail chưa được cấu hình.');
        }
        $message = "From: <$from>\r\nTo: <$recipient>\r\nSubject: Ma xac nhan Thong bao lop hoc\r\n\r\nMa cua ban: $code\r\nMa co hieu luc 60 giay.\r\n";
        $stream = fopen('php://temp', 'w+');
        fwrite($stream, $message);
        rewind($stream);
        $curl = curl_init('smtps://smtp.gmail.com:465');
        curl_setopt_array($curl, [
            CURLOPT_USERNAME => $from,
            CURLOPT_PASSWORD => $secret,
            CURLOPT_MAIL_FROM => $from,
            CURLOPT_MAIL_RCPT => [$recipient],
            CURLOPT_UPLOAD => true,
            CURLOPT_INFILE => $stream,
            CURLOPT_INFILESIZE => strlen($message),
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
            CURLOPT_RETURNTRANSFER => true,
        ]);
        try {
            if (curl_exec($curl) === false) {
                throw new DomainException('Chưa gửi được mã qua Gmail. Hãy thử lại sau.');
            }
        } finally {
            curl_close($curl);
            fclose($stream);
        }
    }
}
