<?php
ob_start();
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(0);
file_put_contents('debug_log.txt', "Reached PHP script at " . date('Y-m-d H:i:s') . "\n", FILE_APPEND);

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
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $Name = trim(mysqli_real_escape_string($con, $_POST['name'] ?? ''));
    $Email = trim(mysqli_real_escape_string($con, $_POST['email'] ?? ''));
    $Phonenumber = trim(mysqli_real_escape_string($con, $_POST['Phone'] ?? ''));
    $Message = trim(mysqli_real_escape_string($con, $_POST['Message'] ?? ''));

    $error_msg = "";
    $phone_err = "";

    if (empty($Name)) {
        $error_msg .= '*Name is required* ';
    }
    if (empty($Phonenumber)) {
        $phone_err .= '*Phone number is required* ';
    }
    if (empty($Email)) {
        $error_msg .= '*Email is required* ';
    }

    $cleanedPhone = preg_replace('/[^0-9]/', '', $Phonenumber);
    if (strlen($cleanedPhone) < 10 || strlen($cleanedPhone) > 15) {
        $phone_err .= '*Enter a valid Mobile Number* ';
    } else {
        $Phonenumber = $cleanedPhone;
    }

    $email_exp = '/^[A-Za-z0-9._%-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,4}$/';
    if (!preg_match($email_exp, $Email)) {
        $error_msg .= 'Please Enter a valid Email Address ';
    } else {
        $cleanedEmail = str_replace(' ', '', $Email);
        if (!filter_var($cleanedEmail, FILTER_VALIDATE_EMAIL)) {
            $error_msg .= 'Invalid email address ';
        } else {
            $Email = $cleanedEmail;
        }
    }

    if (empty($error_msg) && empty($phone_err)) {
        $html = "
            Name: $Name <br>
            Phone Number: $Phonenumber <br>
            Email: $Email <br>
            Message: $Message <br>
        ";

        $query = "INSERT INTO jovo_forms (Name, PhoneNumber, Email, Message) 
                  VALUES ('$Name', '$Phonenumber', '$Email', '$Message')";

        if (mysqli_query($con, $query)) {
            mysqli_close($con);

            require 'phpmailer/src/PHPMailer.php';
            require 'phpmailer/src/SMTP.php';
            require 'phpmailer/src/Exception.php';

            $mail = new PHPMailer(true);

            try {
                $mail->isSMTP();
                $mail->Host = 'smtp.office365.com';
                $mail->SMTPAuth = true;
                $mail->Username = 'Connect@jovoindia.com';
                $mail->Password = 'Jconnect$$2424';
                $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                $mail->Port = 587;

                $mail->SMTPDebug = 0;

                $mail->setFrom('Connect@jovoindia.com', 'JovoIndia');
                $mail->addAddress('Connect@jovoindia.com', 'JovoIndia');
                $mail->isHTML(true);
                $mail->Subject = 'New JovoIndia Inquiry';
                $mail->Body = $html;

                $mail->send();

                http_response_code(200);
                $response['status'] = 'success';
                $response['message'] = 'Form Submitted Successfully';
                ob_clean();
                echo json_encode($response);
                exit();
            } catch (Exception $e) {
                $to = 'Connect@jovoindia.com';
                $subject = 'New JovoIndia Inquiry';
                $headers = "MIME-Version: 1.0\r\n";
                $headers .= "Content-type:text/html;charset=UTF-8\r\n";
                $headers .= 'From: Connect@jovoindia.com' . "\r\n";

                if (mail($to, $subject, $html, $headers)) {
                    http_response_code(200);
                    $response['status'] = 'success';
                    $response['message'] = 'Form Submitted Successfully (via fallback)';
                    ob_clean();
                    echo json_encode($response);
                    exit();
                } else {
                    http_response_code(500);
                    $response['status'] = 'error';
                    $response['message'] = 'Email could not be sent';
                    ob_clean();
                    echo json_encode($response);
                    exit();
                }
            }
        } else {
            http_response_code(500);
            $response['message'] = 'Database error: ' . mysqli_error($con);
            ob_clean();
            echo json_encode($response);
            exit();
        }
    } else {
        http_response_code(400);
        $response['errors'] = ['name' => $error_msg, 'tel' => $phone_err];
        ob_clean();
        echo json_encode($response);
        exit();
    }
} else {
    http_response_code(405);
    $response['message'] = 'Invalid Request Method';
    ob_clean();
    echo json_encode($response);
    exit();
}
