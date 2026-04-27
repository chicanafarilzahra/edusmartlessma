<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class PengajarSetPasswordMail extends Mailable
{
    use SerializesModels;

    public string $name;
    public string $email;
    public string $url;

    public function __construct(string $name, string $email, string $url)
    {
        $this->name = $name;
        $this->email = $email;
        $this->url = $url;
    }

    public function build()
    {
        return $this->subject('Set Password Pengajar - EduSmart')
            ->view('emails.pengajar_set_password');
    }
}

