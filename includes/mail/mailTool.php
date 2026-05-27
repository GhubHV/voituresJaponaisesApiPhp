<?php

require __DIR__ . '/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/PHPMailer/src/SMTP.php';

function sendMail($to, $subject, $bodyTxt, $bodyHtml) {

    
    
    $mail = new PHPMailer(true);
    $mail->isSMTP();
    $mail->Host = 'smtp.ionos.fr';
    $mail->SMTPAuth = true;
    $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
    $mail->Port = 465;
    $mail->Username = 'contact@devhlop.fr';
    $mail->Password = '8MrYEUF:pX$j4$.';
    $mail->setFrom('contact@devhlop.fr', 'Site sur les voitures japonaises');
    $mail->addAddress($to);
    $mail->Subject = $subject;
    $mail->Body = $bodyHtml;
    $mail->AltBody = $bodyTxt;
    $mail->isHTML(true);
    $mail->CharSet = 'UTF-8';
    $mail->WordWrap = 78;

    // signature DKIM

    $mail->DKIM_domain = 'devhlop.fr';
    $mail->DKIM_private = __DIR__ . '/dkim_private.pem';
    $mail->DKIM_selector = 's1';
    $mail->DKIM_passphrase = '';
    $mail->DKIM_identity = $mail->From;

    $resultMail = new stdClass();
    try {
        $mail->send();
        $resultMail->success = true;
        $resultMail->message = "Message sent successfully";
        return $resultMail;
    } catch (Exception $e) {
        $resultMail->success = false;
        $resultMail->message = "Mailer Error: " . $mail->ErrorInfo;
        return $resultMail;
    }
    // if (!$mail->send()) {
    //     echo 'Mailer Error';
    //     return "Mailer Error: " . $mail->ErrorInfo;
    // } else {
    //     echo 'Message sent successfully';
    //     return "Message sent successfully";
    // }
}