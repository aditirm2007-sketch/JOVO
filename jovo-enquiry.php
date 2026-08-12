<?php
include('database.inc.php');
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

session_start();
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST, GET, OPTIONS");
header("Access-Control-Allow-Headers: Content-Type, Authorization");
header('Content-Type: application/json');

$response = [
    'status' => 'error',
    'message' => '',
];

if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
} elseif ($_SERVER['REQUEST_METHOD'] == 'POST') {

    // Updated field names to match your HTML form
    $Name = trim(mysqli_real_escape_string($con, $_POST['name'] ?? ''));
    $Email = trim(mysqli_real_escape_string($con, $_POST['email'] ?? ''));
    $Phonenumber = trim(mysqli_real_escape_string($con, $_POST['Phone-No'] ?? ''));
    $Subject = trim(mysqli_real_escape_string($con, $_POST['Subject'] ?? ''));
    $Message = trim(mysqli_real_escape_string($con, $_POST['Your-Message'] ?? ''));

    $error_msg = "";
    $phone_err = "";

    if (empty($Name)) {
        $error_msg .= '*Name is required*';
    }
    if (empty($Phonenumber)) {
        $phone_err .= '*Phone number is required*';
    }
    if (empty($Email)) {
        $error_msg .= '*Email is required*';
    }
    if (empty($Subject)) {
        $error_msg .= '*Please enter what you are looking for*';
    }

    // Validate phone number
    $cleanedPhone = preg_replace('/[^0-9]/', '', $Phonenumber); 
    if (strlen($cleanedPhone) < 10 || strlen($cleanedPhone) > 15) {
        $phone_err .= '*Enter a valid Mobile Number*';
    } else {
        $Phonenumber = $cleanedPhone;
    }

    // Validate email
    $email_exp = '/^[A-Za-z0-9._%-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,4}$/';
    if (!preg_match($email_exp, $Email)) {
        $error_msg .= 'Please Enter an valid Email Address';
    } else {
        // Remove spaces from the email address
        $cleanedEmail = str_replace(' ', '', $Email);

        // Check if the cleaned email address is valid
        if (!filter_var($cleanedEmail, FILTER_VALIDATE_EMAIL)) {
            $error_msg .= 'You entered an invalid email<br/>';
        } else {
            // Use the cleaned email address
            $Email = $cleanedEmail;
        }
    }

    if (empty($error_msg) && empty($phone_err)) {
        $html = "
                Name: $Name <br>
                Phone Number: $Phonenumber <br>
                Email: $Email <br>
                Subject: $Subject <br>
                Message: $Message <br>
            ";

        // Updated database query to match your form fields
        $query = "INSERT INTO jovo_enquiries (Name, PhoneNumber, Email, Subject, Message) 
                  VALUES ('$Name', '$Phonenumber', '$Email', '$Subject', '$Message')";
        
        if (mysqli_query($con, $query)) {
            mysqli_close($con);

            // Send email using PHPMailer
            require 'phpmailer/src/PHPMailer.php';
            require 'phpmailer/src/SMTP.php';
            require 'phpmailer/src/Exception.php';

            $mail = new PHPMailer(true);

            try {
                // METHOD 1: Using Microsoft 365 SMTP with Authentication (Recommended)
                $mail->isSMTP();
                $mail->Host = 'smtp.office365.com';  // Microsoft 365 SMTP server
                $mail->SMTPAuth = true;
                $mail->Username = 'Connect@jovoindia.com';  // Replace with your actual GoDaddy domain email
                $mail->Password = 'Jconnect$$2424';   // Replace with your email password or app password
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;
                
                // Optional: For debugging
                $mail->SMTPDebug = 2;
                
                // Email configuration
                $mail->setFrom('Connect@jovoindia.com', 'JovoIndia');  // Use your domain email
                $mail->addAddress('Connect@jovoindia.com', 'JovoIndia'); // Where to receive the emails
                $mail->isHTML(true);
                $mail->Subject = 'New JovoIndia Inquiry';
                $mail->Body = $html;
                
                $mail->send();
                
                $response['status'] = 'success';
                $response['message'] = 'Form Submitted Successfully';
                http_response_code(200); 
                
            } catch (Exception $e) {
                // METHOD 2: Fallback to local mail() function (No authentication needed)
                $to = 'Connect@jovoindia.com';  // Replace with your domain email
                $subject = 'New JovoIndia Inquiry';
                $headers = "MIME-Version: 1.0" . "\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
                $headers .= 'From: Connect@jovoindia.com' . "\r\n";  // Use your domain email
                
                if (mail($to, $subject, $html, $headers)) {
                    $response['status'] = 'success';
                    $response['message'] = 'Form Submitted Successfully';
                    http_response_code(200);
                } else {
                    $response['status'] = 'error';
                    $response['message'] = 'Failed to send email: ' . $mail->ErrorInfo;
                    http_response_code(500);
                }
            }
        } else {
            $response['message'] = 'Database error: ' . mysqli_error($con);
            http_response_code(500);
        }
    } else {
        $response['errors'] = ['name' => $error_msg, 'tel' => $phone_err];
        http_response_code(400);
    }
} else {
    $response['message'] = 'Invalid Request Method';
    http_response_code(405); 
}

echo json_encode($response);
?>