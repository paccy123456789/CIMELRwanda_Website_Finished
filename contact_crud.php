<?php
declare(strict_types=1);
session_start();
require_once __DIR__ . '/db.php';

// PHPMailer Autoload (assuming it's installed via Composer or manually included)
// require_once 'path/to/PHPMailer/src/PHPMailer.php';
// require_once 'path/to/PHPMailer/src/SMTP.php';
// require_once 'path/to/PHPMailer/src/Exception.php';
// use PHPMailer\PHPMailer\PHPMailer;
// use PHPMailer\PHPMailer\SMTP;
// use PHPMailer\PHPMailer\Exception;

$action = $_POST['action'] ?? '';

try {
    if ($action === 'create') {
        $name = trim($_POST['name']);
        $email = trim($_POST['email']);
        $subject = trim($_POST['subject']);
        $message = trim($_POST['message']);

        if (empty($name) || empty($email) || empty($subject) || empty($message)) {
            throw new RuntimeException("All fields are required.");
        }

        // Insert into contacts table
        $stmt = $pdo->prepare("INSERT INTO contacts (name, email, subject, message) VALUES (?, ?, ?, ?)");
        $stmt->execute([$name, $email, $subject, $message]);

        // Send automated acknowledgment email to the sender
        // This is a placeholder. In a real application, you would configure PHPMailer or similar.
        /*
        $mail = new PHPMailer(true);
        try {
            //Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.example.com'; // Set the SMTP server to send through
            $mail->SMTPAuth   = true;
            $mail->Username   = 'user@example.com'; // SMTP username
            $mail->Password   = 'secret';           // SMTP password
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            //Recipients
            $mail->setFrom('no-reply@yourconsultancy.com', 'CiMEL Rwanda');
            $mail->addAddress($email, $name); // Add a recipient

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Thank you for your inquiry - CiMEL Rwanda';
            $mail->Body    = "Dear " . htmlspecialchars($name) . ",<br><br>"
                           . "Thank you for contacting CiMEL Rwanda. We have received your message regarding '" . htmlspecialchars($subject) . "'.<br>"
                           . "We will review your query and get back to you shortly on this email address.<br><br>"
                           . "Best regards,<br>CiMEL Rwanda Team";
            $mail->send();
        } catch (Exception $e) {
            // Log the email error, but don't stop the user's submission
            error_log("Acknowledgment email could not be sent. Mailer Error: {$mail->ErrorInfo}");
        }
        */

        $_SESSION['flash'] = "Your query has been sent successfully. You will receive feedback on your given email shortly.";
        header('Location: contact.php');
        exit;

    } elseif ($action === 'mark_read') {
        if (empty($_SESSION['user_id'])) { // Only logged-in users can perform this
            throw new RuntimeException("Unauthorized access.");
        }
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("UPDATE contacts SET status = 'read' WHERE id = ? AND status = 'new'");
        $stmt->execute([$id]);
        $_SESSION['flash'] = "Query marked as read.";
        header('Location: dashboard.php#queries');
        exit;

    } elseif ($action === 'reply') {
        if (empty($_SESSION['user_id'])) { // Only logged-in users can perform this
            throw new RuntimeException("Unauthorized access.");
        }
        $id = (int)$_POST['id'];
        $reply_message = trim($_POST['reply_message']);
        $recipient_email = trim($_POST['recipient_email']);
        $original_subject = trim($_POST['original_subject']);

        if (empty($reply_message) || empty($recipient_email) || empty($original_subject)) {
            throw new RuntimeException("Reply message, recipient email, and original subject are required.");
        }

        // Send reply email to the client
        // This is a placeholder. In a real application, you would configure PHPMailer or similar.
        /*
        $mail = new PHPMailer(true);
        try {
            //Server settings
            $mail->isSMTP();
            $mail->Host       = 'smtp.example.com';
            $mail->SMTPAuth   = true;
            $mail->Username   = 'user@example.com';
            $mail->Password   = 'secret';
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
            $mail->Port       = 465;

            //Recipients
            $mail->setFrom('info@yourconsultancy.com', 'CiMEL Rwanda Support');
            $mail->addAddress($recipient_email);

            // Content
            $mail->isHTML(true);
            $mail->Subject = 'Re: ' . htmlspecialchars($original_subject);
            $mail->Body    = "Dear Client,<br><br>"
                           . "Thank you for your message. Here is our reply:<br><br>"
                           . nl2br(htmlspecialchars($reply_message)) . "<br><br>"
                           . "Best regards,<br>CiMEL Rwanda Support Team";
            $mail->send();

            // Update contact status to 'replied'
            $stmt = $pdo->prepare("UPDATE contacts SET status = 'replied' WHERE id = ?");
            $stmt->execute([$id]);
            $_SESSION['flash'] = "Reply sent and query marked as replied.";

        } catch (Exception $e) {
            error_log("Reply email could not be sent. Mailer Error: {$mail->ErrorInfo}");
            $_SESSION['flash'] = "Error sending reply email: " . $mail->ErrorInfo;
        }
        */
        // For now, just update status
        $stmt = $pdo->prepare("UPDATE contacts SET status = 'replied' WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash'] = "Reply processed and query marked as replied (email sending is a placeholder).";
        header('Location: dashboard.php#queries');
        exit;

    } elseif ($action === 'delete') {
        if (empty($_SESSION['user_id'])) { // Only logged-in users can perform this
            throw new RuntimeException("Unauthorized access.");
        }
        $id = (int)$_POST['id'];
        $stmt = $pdo->prepare("DELETE FROM contacts WHERE id = ?");
        $stmt->execute([$id]);
        $_SESSION['flash'] = "Query deleted.";
        header('Location: dashboard.php#queries');
        exit;
    }

} catch (Throwable $e) {
    $_SESSION['flash'] = "Error: " . $e->getMessage();
    if ($action === 'create') {
        header('Location: contact.php');
    } else {
        header('Location: dashboard.php#queries');
    }
    exit;
}
