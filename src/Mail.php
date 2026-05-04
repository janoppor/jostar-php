<?php

namespace Jostar\Php; 

use PHPMailer\PHPMailer\PHPMailer;

class Mail {

    public static function send($to, $subject, $viewName, $data = [] ) {
        $mail = new PHPMailer(true);
        $mail->isSMTP();
        $mail->Host       = Config::get('mail/host');
        $mail->SMTPAuth   = true;
        $mail->Username   = Config::get('mail/username');
        $mail->Password   = Config::get('mail/password');
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet = 'UTF-8';
        //$mail->isHTML(true);
        //$mail->AltBody = '';

        $mail->setFrom(Config::get('mail/from'));
        $mail->Subject = $subject;        
        $mail->addAddress($to);
        //$mail->addBCC('office@stadtsalon-safari.de');
        
        $mail->Body = view($viewName, $data)->render();
        $mail->send();
    }


}


