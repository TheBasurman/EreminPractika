<?php

trait Formatter
{
    public static $uppercase = false;

    public function format($text)
    {
        $now = date("d.m.Y H:i");
        $out = "[{$now}] {$text}";
        return self::$uppercase ? mb_strtoupper($out) : $out;
    }
}

interface Notifiable
{
    public function send($message);
    public function getChannel();
}

abstract class Notification implements Notifiable
{
    use Formatter;

    protected $recipient;

    public function __construct($recipient)
    {
        $this->recipient = $recipient;
    }

    public function log($message)
    {
        $channel = $this->getChannel();
        echo $this->format("Канал {$channel}, получатель {$this->recipient}: {$message}") . "\n";
    }

    abstract public function send($message);
}

class EmailNotification extends Notification
{
    public function send($message)
    {
        echo "Письмо отправлено на {$this->recipient}: {$message}\n";
    }

    public function getChannel()
    {
        return "email";
    }
}

class SmsNotification extends Notification
{
    public function send($message)
    {
        echo "SMS на номер {$this->recipient}: {$message}\n";
    }

    public function getChannel()
    {
        return "sms";
    }
}

class PushNotification extends Notification
{
    public function send($message)
    {
        echo "Push-уведомление на устройство {$this->recipient}: {$message}\n";
    }

    public function getChannel()
    {
        return "push";
    }
}

function notifyAll(array $channels, $message)
{
    foreach ($channels as $ch) {
        $ch->send($message);
        $ch->log($message);
    }
}

// --- Демонстрация ---
$email = new EmailNotification("student@university.ru");
$sms   = new SmsNotification("+7 900 123-45-67");
$push  = new PushNotification("iPhone 13");

notifyAll([$email, $sms, $push], "Завтра переносится пара по информатике");