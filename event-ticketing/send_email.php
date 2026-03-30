<?php
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Tải PHPMailer từ thư mục libs
require __DIR__ . '/ftpupload.net/htdocs/event-ticketing/libs/PHPMailer/src/Exception.php';
require __DIR__ . '/ftpupload.net/htdocs/event-ticketing/libs/PHPMailer/src/PHPMailer.php';
require __DIR__ . '/ftpupload.net/htdocs/event-ticketing/libs/PHPMailer/src/SMTP.php';

function send_email($recipient_email, $recipient_name, $event_details, $booking_id) {
    // Cấu hình SMTP (Sử dụng Gmail SMTP)
    $smtp_username = 'an.113tin.cva@gmail.com'; // Email Gmail của bạn
    $smtp_password = 'tusdvtskhkenmnhn'; // App Password (bỏ dấu cách)
    $from_email = 'an.113tin.cva@gmail.com';
    $from_name = 'EventHub Booking System';

    $mail = new PHPMailer(true);

    try {
        // Cấu hình Server Settings
        $mail->isSMTP();
        $mail->Host       = 'smtp.gmail.com';
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp_username;
        $mail->Password   = $smtp_password;
        $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS;
        $mail->Port       = 465;
        $mail->CharSet    = 'UTF-8';

        // Cấu hình Recipients
        $mail->setFrom($from_email, $from_name);
        $mail->addAddress($recipient_email, $recipient_name);

        // Cấu hình Content
        $mail->isHTML(true);
        if ($booking_id === 'WELCOME') {
            $mail->Subject = 'Chào mừng đến với EventHub - Nền tảng Đặt vé Sự kiện Hàng đầu!';
        } else {
            $mail->Subject = 'Xác nhận Đặt chỗ Thành công - EventHub - #' . $booking_id;
        }
        
        $body = "";
        
        if ($booking_id === 'WELCOME') {
            $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; }
                    .header { background-color: #007bff; color: white; padding: 10px 20px; text-align: center; border-radius: 5px 5px 0 0; }
                    .content { padding: 20px; }
                    .footer { margin-top: 30px; font-size: 0.9em; color: #777; text-align: center; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>🎉 Chào mừng đến với EventHub</h2>
                    </div>
                    <div class='content'>
                        <p>Xin chào <strong>" . htmlspecialchars($recipient_name) . "</strong>,</p>
                        
                        <p>Chúng tôi rất vui mừng chào đón bạn đến với EventHub! Tài khoản của bạn đã được tạo thành công.</p>
                        <p>Bây giờ bạn có thể đăng nhập để khám phá và đặt vé cho hàng ngàn sự kiện hấp dẫn.</p>
                        
                        <p>Chúc bạn có những trải nghiệm tuyệt vời với EventHub!</p>
                        
                        <p>Trân trọng,</p>
                        <p><strong>Đội ngũ EventHub</strong></p>
                    </div>
                    <div class='footer'>
                        <p>Đây là email tự động, vui lòng không trả lời.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            $mail->AltBody = 'Chào mừng đến với EventHub! Tài khoản của bạn đã được tạo thành công. Bạn có thể đăng nhập ngay để khám phá các sự kiện.';
        } else {
            $body = "
            <html>
            <head>
                <style>
                    body { font-family: Arial, sans-serif; line-height: 1.6; color: #333; }
                    .container { max-width: 600px; margin: 0 auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; background: #f9f9f9; }
                    .header { background-color: #00e676; color: white; padding: 15px 20px; text-align: center; border-radius: 5px 5px 0 0; }
                    .content { padding: 20px; background: white; }
                    .details { margin-top: 20px; border-top: 2px solid #00e676; padding-top: 15px; }
                    .details p { margin: 8px 0; }
                    .footer { margin-top: 30px; font-size: 0.9em; color: #777; text-align: center; }
                    .highlight { color: #00e676; font-weight: bold; }
                </style>
            </head>
            <body>
                <div class='container'>
                    <div class='header'>
                        <h2>🎟️ Xác nhận Đặt chỗ Thành công</h2>
                    </div>
                    <div class='content'>
                        <p>Xin chào <strong>" . htmlspecialchars($recipient_name) . "</strong>,</p>
                        
                        <p>Cảm ơn bạn đã đặt vé tại <strong>EventHub</strong>! Dưới đây là chi tiết đặt chỗ của bạn:</p>
                        
                        <div class='details'>
                            <p><strong>Mã Đặt chỗ:</strong> <span class='highlight'>#" . htmlspecialchars($booking_id) . "</span></p>
                            <p><strong>Sự kiện:</strong> " . htmlspecialchars($event_details['name']) . "</p>
                            <p><strong>Địa điểm:</strong> " . htmlspecialchars($event_details['location']) . "</p>
                            <p><strong>Ngày & Giờ:</strong> " . htmlspecialchars($event_details['date']) . "</p>
                            <p><strong>Ghế đã chọn:</strong> " . htmlspecialchars($event_details['seats']) . "</p>
                            <p><strong>Số lượng vé:</strong> " . htmlspecialchars($event_details['quantity']) . "</p>
                            <p><strong>Tổng cộng:</strong> <span class='highlight'>" . htmlspecialchars($event_details['total_price']) . "</span></p>
                        </div>

                        <p style='margin-top: 20px;'>Vui lòng giữ email này để tham gia sự kiện. Nếu có bất kỳ thắc mắc nào, vui lòng liên hệ với chúng tôi.</p>
                        
                        <p>Trân trọng,</p>
                        <p><strong>Đội ngũ EventHub</strong></p>
                    </div>
                    <div class='footer'>
                        <p>Đây là email tự động, vui lòng không trả lời.</p>
                        <p>© 2025 EventHub. All rights reserved.</p>
                    </div>
                </div>
            </body>
            </html>
            ";
            
            $mail->AltBody = 'Xác nhận Đặt chỗ Thành công - EventHub - #' . $booking_id . "\n\n" .
                             "Sự kiện: {$event_details['name']}\n" .
                             "Địa điểm: {$event_details['location']}\n" .
                             "Ngày & Giờ: {$event_details['date']}\n" .
                             "Ghế: {$event_details['seats']}\n" .
                             "Số lượng: {$event_details['quantity']}\n" .
                             "Tổng cộng: {$event_details['total_price']}";
        }
        
        $mail->Body = $body;

        $mail->send();
        return true;
    } catch (Exception $e) {
        // Ghi log lỗi để debug
        error_log("Lỗi gửi email: {$mail->ErrorInfo}");
        return false;
    }
}
?>

