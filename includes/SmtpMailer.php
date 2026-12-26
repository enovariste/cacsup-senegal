<?php
/** Minimal authenticated SMTP client for the recommendation email code. */
class SmtpMailer {
    private $host;
    private $port;
    private $encryption;
    private $username;
    private $password;
    private $fromAddress;
    private $fromName;

    public function __construct(array $config) {
        $this->host = trim($config['host'] ?? '');
        $this->port = (int) ($config['port'] ?? 587);
        $this->encryption = strtolower(trim($config['encryption'] ?? 'tls'));
        $this->username = (string) ($config['username'] ?? '');
        $this->password = (string) ($config['password'] ?? '');
        $this->fromAddress = trim($config['from_address'] ?? '');
        $this->fromName = trim($config['from_name'] ?? 'CACSUP Sénégal');
    }

    public function sendText($recipient, $subject, $body) {
        if ($this->host === '' || $this->username === '' || $this->password === '' ||
            !filter_var($this->fromAddress, FILTER_VALIDATE_EMAIL) ||
            !filter_var($recipient, FILTER_VALIDATE_EMAIL)) {
            throw new RuntimeException('SMTP settings are incomplete or invalid.');
        }
        if ($this->port < 1 || $this->port > 65535 || !in_array($this->encryption, ['tls', 'ssl'], true)) {
            throw new RuntimeException('SMTP port or encryption mode is invalid.');
        }
        foreach ([$this->host, $this->fromName, $subject] as $headerValue) {
            if (preg_match('/[\r\n]/', $headerValue)) {
                throw new RuntimeException('Invalid newline in SMTP configuration or message header.');
            }
        }

        $remote = ($this->encryption === 'ssl' ? 'ssl://' : 'tcp://') . $this->host . ':' . $this->port;
        $context = stream_context_create([
            'ssl' => [
                'verify_peer' => true,
                'verify_peer_name' => true,
                'peer_name' => $this->host
            ]
        ]);
        $socket = @stream_socket_client($remote, $errorNumber, $errorMessage, 20, STREAM_CLIENT_CONNECT, $context);
        if (!$socket) {
            throw new RuntimeException('Unable to connect to the configured SMTP server.');
        }

        stream_set_timeout($socket, 20);
        try {
            $this->expect($socket, [220]);
            $serverName = preg_replace('/[^A-Za-z0-9.-]/', '', $_SERVER['SERVER_NAME'] ?? 'localhost');
            if ($serverName === '') $serverName = 'localhost';
            $this->command($socket, 'EHLO ' . $serverName, [250]);

            if ($this->encryption === 'tls') {
                $this->command($socket, 'STARTTLS', [220]);
                if (!stream_socket_enable_crypto($socket, true, STREAM_CRYPTO_METHOD_TLS_CLIENT)) {
                    throw new RuntimeException('Could not establish the configured TLS connection.');
                }
                $this->command($socket, 'EHLO ' . $serverName, [250]);
            }

            $this->command($socket, 'AUTH LOGIN', [334]);
            $this->command($socket, base64_encode($this->username), [334]);
            $this->command($socket, base64_encode($this->password), [235]);
            $this->command($socket, 'MAIL FROM:<' . $this->fromAddress . '>', [250]);
            $this->command($socket, 'RCPT TO:<' . $recipient . '>', [250, 251]);
            $this->command($socket, 'DATA', [354]);

            $encodedName = '=?UTF-8?B?' . base64_encode($this->fromName) . '?=';
            $encodedSubject = '=?UTF-8?B?' . base64_encode($subject) . '?=';
            $message = 'From: ' . $encodedName . ' <' . $this->fromAddress . ">\r\n" .
                'To: <' . $recipient . ">\r\n" .
                'Subject: ' . $encodedSubject . "\r\n" .
                "MIME-Version: 1.0\r\n" .
                "Content-Type: text/plain; charset=UTF-8\r\n" .
                "Content-Transfer-Encoding: 8bit\r\n\r\n" .
                str_replace(["\r\n", "\r", "\n"], "\r\n", $body);
            $message = preg_replace('/(^|\r\n)\./', '$1..', $message);
            if (fwrite($socket, $message . "\r\n.\r\n") === false) {
                throw new RuntimeException('Could not write the SMTP message.');
            }
            $this->expect($socket, [250]);
            $this->command($socket, 'QUIT', [221]);
        } finally {
            fclose($socket);
        }
    }

    private function command($socket, $command, array $expectedCodes) {
        if (fwrite($socket, $command . "\r\n") === false) {
            throw new RuntimeException('Could not write an SMTP command.');
        }
        return $this->expect($socket, $expectedCodes);
    }

    private function expect($socket, array $expectedCodes) {
        $response = '';
        do {
            $line = fgets($socket, 2048);
            if ($line === false) {
                $metadata = stream_get_meta_data($socket);
                throw new RuntimeException(!empty($metadata['timed_out']) ? 'SMTP server timed out.' : 'SMTP server closed the connection.');
            }
            $response .= $line;
        } while (isset($line[3]) && $line[3] === '-');

        $code = (int) substr($response, 0, 3);
        if (!in_array($code, $expectedCodes, true)) {
            throw new RuntimeException('SMTP server rejected a command (response ' . $code . ').');
        }
        return $response;
    }
}
