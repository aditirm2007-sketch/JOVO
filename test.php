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
                $mail->isSMTP();
                $mail->Host = 'smtp.hostinger.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'info@3mcarcarestudios.com'; 
                $mail->Password = '3Mcarcare@2025';        
                $mail->SMTPSecure = 'tls';
                $mail->Port = 587;

                // Email to customer
                $mail->setFrom('info@3mcarcarestudios.com', 'Car Service Center');
                $mail->addAddress('3mcarcarestudios@gmail.com', 'Car Service Admin');
                $mail->Subject = 'New Car Service Inquiry';
                $mail->Body = $html;
                $mail->send();
                
                $response['status'] = 'success';
                $response['message'] = 'Form Submitted Successfully';
                http_response_code(200); 
            } catch (Exception $e) {
                $response['status'] = 'success';
                $response['message'] = 'Form Submitted Successfully, but there was an error sending the email: ' . $mail->ErrorInfo;
                http_response_code(200); 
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