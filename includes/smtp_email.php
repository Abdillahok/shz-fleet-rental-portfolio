<?php
require_once('smtp_config.php');

class SimpleSMTP {
    private $host;
    private $port;
    private $username;
    private $password;
    private $encryption;

    public function __construct($host, $port, $username, $password, $encryption = 'tls') {
        $this->host = $host;
        $this->port = $port;
        $this->username = $username;
        $this->password = $password;
        $this->encryption = $encryption;
    }

    public function send($to, $subject, $message, $fromName, $fromEmail) {
        // DETECT SIMULATION/DEVELOPMENT MODE
        if (empty($this->username) || $this->username === 'your-email@gmail.com' || strpos($this->username, '@') === false) {
            $log_dir = dirname(__DIR__) . '/scratch';
            if (!is_dir($log_dir)) {
                mkdir($log_dir, 0777, true);
            }
            $log_file = $log_dir . '/otp_debug.log';
            
            // Extract OTP code for easy viewing in the log
            preg_match('/\b\d{6}\b/', $message, $matches);
            $otp = isset($matches[0]) ? $matches[0] : 'N/A';
            
            $log_entry = "[" . date('Y-m-d H:i:s') . "] =======================================\n";
            $log_entry .= "TO: $to\n";
            $log_entry .= "SUBJECT: $subject\n";
            $log_entry .= "EXTRACTED OTP: $otp\n";
            $log_entry .= "CONTENT:\n$message\n";
            $log_entry .= "=========================================================\n\n";
            
            file_put_contents($log_file, $log_entry, FILE_APPEND);
            return 'SIMULATED';
        }

        $host = $this->host;
        if ($this->encryption === 'tls') {
            $socket = fsockopen($host, $this->port, $errno, $errstr, 15);
        } else if ($this->encryption === 'ssl') {
            $socket = fsockopen('ssl://' . $host, $this->port, $errno, $errstr, 15);
        } else {
            $socket = fsockopen($host, $this->port, $errno, $errstr, 15);
        }

        if (!$socket) {
            return "Connection failed: $errstr ($errno)";
        }

        $this->readSocket($socket); // Read Greeting

        $this->writeSocket($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?: 'localhost'));
        $this->readSocket($socket);

        if ($this->encryption === 'tls') {
            $this->writeSocket($socket, "STARTTLS");
            $res = $this->readSocket($socket);
            if (strpos($res, '220') === false) {
                fclose($socket);
                return "STARTTLS failed: $res";
            }
            if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                fclose($socket);
                return "Crypto enable failed";
            }
            // Send EHLO again after TLS initialization
            $this->writeSocket($socket, "EHLO " . ($_SERVER['SERVER_NAME'] ?: 'localhost'));
            $this->readSocket($socket);
        }

        $this->writeSocket($socket, "AUTH LOGIN");
        $this->readSocket($socket);

        $this->writeSocket($socket, base64_encode($this->username));
        $this->readSocket($socket);

        $this->writeSocket($socket, base64_encode($this->password));
        $res = $this->readSocket($socket);
        if (strpos($res, '235') === false) {
            fclose($socket);
            return "Authentication failed: $res";
        }

        $this->writeSocket($socket, "MAIL FROM: <$fromEmail>");
        $this->readSocket($socket);

        $this->writeSocket($socket, "RCPT TO: <$to>");
        $this->readSocket($socket);

        $this->writeSocket($socket, "DATA");
        $this->readSocket($socket);

        $headers = [
            "MIME-Version: 1.0",
            "Content-type: text/html; charset=utf-8",
            "To: <$to>",
            "From: =?UTF-8?B?" . base64_encode($fromName) . "?= <$fromEmail>",
            "Subject: =?UTF-8?B?" . base64_encode($subject) . "?=",
            "Date: " . date('r'),
            "Message-ID: <" . time() . "-" . md5($to) . "@" . ($_SERVER['SERVER_NAME'] ?: 'localhost') . ">"
        ];

        $emailData = implode("\r\n", $headers) . "\r\n\r\n" . $message . "\r\n.";
        $this->writeSocket($socket, $emailData);
        $res = $this->readSocket($socket);

        $this->writeSocket($socket, "QUIT");
        $this->readSocket($socket);

        fclose($socket);
        return true;
    }

    private function writeSocket($socket, $data) {
        fwrite($socket, $data . "\r\n");
    }

    private function readSocket($socket) {
        $data = '';
        while ($str = fgets($socket, 515)) {
            $data .= $str;
            if (substr($str, 3, 1) == " ") {
                break;
            }
        }
        return $data;
    }
}
?>
