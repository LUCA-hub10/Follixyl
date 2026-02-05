<?php
require_once('wp-load.php');

$to = 'no-reply@follixyl.com';
$subject = 'Test SMTP';
$message = 'Bonjour, ceci est un test.';
$headers = ['Content-Type: text/html; charset=UTF-8'];

if(wp_mail($to, $subject, $message, $headers)){
    echo 'Mail envoyé !';
} else {
    echo 'Échec de l’envoi.';
}