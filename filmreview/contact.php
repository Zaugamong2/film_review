<?php
require 'includes/functions.php';

$errors = [];
$values = ['name' => '', 'email' => '', 'message' => ''];
$sent = (int)($_GET['sent'] ?? 0); // 1 = emailed, 2 = saved only

try {
    if (isset($_POST['message'])) {
        $values = [
            'name'    => trim($_POST['name'] ?? ''),
            'email'   => trim($_POST['email'] ?? ''),
            'message' => trim($_POST['message'] ?? ''),
        ];

        if ($values['name'] === '' || mb_strlen($values['name']) > 100) {
            $errors[] = 'Enter your name (up to 100 characters).';
        }
        if (!filter_var($values['email'], FILTER_VALIDATE_EMAIL) || mb_strlen($values['email']) > 150) {
            $errors[] = 'Enter a valid email address.';
        }
        if (mb_strlen($values['message']) < 10 || mb_strlen($values['message']) > 2000) {
            $errors[] = 'Write a message of 10 to 2000 characters.';
        }

        if (!$errors) {
            include 'includes/DatabaseConnection.php';

            // Remove line breaks from the name so it cannot inject extra mail headers.
            $safeName = str_replace(["\r", "\n"], ' ', $values['name']);

            // Email to the administrator. Reply-To is the visitor, so pressing Reply answers them.
            $subject = SITE_NAME . ' contact form: ' . $safeName;
            $body = "From: $safeName <{$values['email']}>\r\n\r\n" . $values['message'];

            // The message is always stored too, so nothing is lost if the mail server is down.
            $emailed = sendMail(ADMIN_EMAIL, $subject, $body, $values['email']) ? 1 : 0;

            // Auto-reply to the visitor. If it fails the visitor still sees the thank-you (the message is saved).
            sendMail(
                $values['email'],
                'Thank you for contacting ' . SITE_NAME,
                "Hello $safeName,\r\n\r\n"
                . "Thank you for contacting us. We have received your message and we will reply to you shortly.\r\n\r\n"
                . "Your message:\r\n" . $values['message'] . "\r\n\r\n"
                . "Regards,\r\n" . SITE_NAME
            );

            $sql = 'INSERT INTO contact_message SET
                name = :name, email = :email, message = :message, sentdate = NOW(), emailed = :emailed';
            query($pdo, $sql, [
                ':name' => $values['name'],
                ':email' => $values['email'],
                ':message' => $values['message'],
                ':emailed' => $emailed,
            ]);
            redirect('contact.php?sent=' . ($emailed ? 1 : 2)); // 1 = admin emailed, 2 = saved only
        }
    }

    $title = 'Contact the administrator';
    ob_start();
    include 'templates/contact.html.php';
    $output = ob_get_clean();
} catch (PDOException $e) {
    $title = 'An error has occurred';
    $output = 'Database error: ' . h($e->getMessage());
}
include 'templates/layout.html.php';
